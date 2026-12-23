"""One Publish command: validate, build PDFs, check, commit/push, stage and activate.
Private credentials are read outside the checkout. FTPS certificate checks stay enabled.
"""
from pathlib import Path, PurePosixPath
import argparse, contextlib, datetime, ftplib, hashlib, io, json, os, re, ssl, subprocess, sys
from concurrent.futures import ThreadPoolExecutor, as_completed
import threading
import secrets
import time

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get('XUVERSE_PHP', r'C:\xampp\php\php.exe' if os.name == 'nt' else 'php')
DEFAULT_CONFIG = Path.home()/'.codex/private-config/xuverse-deploy.json'

def run(*args, capture=False):
    return subprocess.check_output(args, cwd=ROOT, text=True).rstrip() if capture else subprocess.run(args,cwd=ROOT,check=True)

def allowed(name):
    p=PurePosixPath(name)
    if '__pycache__' in p.parts or p.suffix in {'.pyc','.zip','.sql','.log','.bak','.pem','.key'}: return False
    return (p.parts[0] in {'admin','includes','assets','content','scripts'} or name in {'.htaccess','.gitignore','.gitattributes','README.md','DEPLOYMENT.md','PUBLISH.md','CONTENT-GUIDE.md','REFINEMENT-CHECKLIST.md','ALIGNMENT-CHECKLIST.md','composer.json','composer.lock'} or (len(p.parts)==1 and p.suffix=='.php' and not name.startswith('config.') and 'backup' not in name))

def release_files(revision):
    names=run('git','ls-tree','-r','--name-only',revision,capture=True).splitlines()
    return [name for name in names if PurePosixPath(name).parts[0] in {'admin','includes','assets','content'} or name=='.htaccess' or (len(PurePosixPath(name).parts)==1 and name.endswith('.php') and not name.startswith('config.') and 'backup' not in name)]

def blob(revision,name):
    return subprocess.check_output(['git','show',revision+':'+name],cwd=ROOT)

def assert_publishable(read, exists):
    # Canonical source is versioned publicly. Do not push unfinished private work.
    collections = ['articles', 'projects', 'media']
    # Older retained releases predate Published; keep rollback verification compatible.
    if exists('content/published.json'):
        collections.append('published')
    for collection in collections:
        entries = json.loads(read('content/' + collection + '.json'))
        drafts = [entry.get('slug', '(unnamed)') for entry in entries
                  if entry.get('publication_status', 'published') != 'published']
        if drafts:
            raise RuntimeError('Publish stopped before GitHub/hosting: review local drafts in '
                               + collection + ': ' + ', '.join(drafts)
                               + '. Keep unfinished work in a private backup outside canonical content.')

def workspace_snapshot():
    # Git's inventory excludes ignored private/output files. Only Publish inputs count.
    names = run('git','ls-files','-z','--cached','--others','--exclude-standard',capture=True).split('\0')
    snapshot = {}
    for name in sorted(set(name for name in names if name and allowed(name))):
        path = ROOT/name
        try:
            before = path.stat()
            if not path.is_file(): continue
            digest = hashlib.sha256(path.read_bytes()).hexdigest()
            after = path.stat()
        except FileNotFoundError:
            snapshot[name] = None
            continue
        if (before.st_size,before.st_mtime_ns) != (after.st_size,after.st_mtime_ns):
            raise RuntimeError('Source changed while Publish was reading it: '+name)
        snapshot[name] = (digest,after.st_size,after.st_mtime_ns)
    return snapshot

def assert_workspace_unchanged(expected, phase):
    actual = workspace_snapshot()
    changed = sorted(name for name in expected.keys() | actual.keys()
                     if expected.get(name) != actual.get(name))
    if changed:
        raise RuntimeError('Source changed '+phase+': '+', '.join(changed[:8])
                           + '. Review the newer edits and run Publish again; GitHub has not been updated.')

def assert_index_matches_workspace(revision=None):
    diff_args = ['git','diff','-z','--name-only'] + ([revision] if revision else [])
    unstaged = run(*diff_args,capture=True).split('\0')
    untracked = run('git','ls-files','-z','--others','--exclude-standard',capture=True).split('\0')
    changed = sorted(set(name for name in unstaged+untracked if name and allowed(name)))
    if changed:
        raise RuntimeError('Publish inputs differ from the staged source: '+', '.join(changed[:8])
                           + '. Review staging before publishing.')

def assert_public_paths(names):
    # Match the stable host router's private-path protection before publishing.
    blocked = re.compile(r'(^|/)(\.|content|output|backups|scripts|includes|database|vendor|tmp|dist|presentation-output)', re.I)
    for name in names:
        if name.startswith('admin/includes/'):
            continue
        if name.startswith(('assets/', 'admin/')) and blocked.search(name):
            raise RuntimeError('Public asset or admin route is blocked by hosting privacy rules: ' + name)

ATTEMPTS = 5 # Tries per host operation before a dropped connection stops Publish.
UPLOADS = 2 # The free host resets connections more often with more parallel transfers.

def dropped(error):
    # Refused logins, missing files and untrusted certificates are answers, not drops.
    if isinstance(error,ssl.SSLCertVerificationError): return False
    if isinstance(error,ftplib.error_temp): return str(error)[:3] in {'421','425','426'}
    return isinstance(error,(OSError,EOFError))

class Host:
    def __init__(self,config):
        self.config=config; self.root=config['root'].rstrip('/'); self.ftp=None
        self.persist(lambda: None)
    def connect(self):
        ftp=ftplib.FTP_TLS(context=ssl.create_default_context(),timeout=45)
        try:
            ftp.connect(self.config.get('connect_ip',self.config['host']),21)
            ftp.host=self.config['host'] # TLS SNI/hostname validation still uses the documented hostname.
            ftp.login(self.config['user'],self.config['password']); ftp.prot_p()
        except Exception:
            ftp.close(); raise
        self.ftp=ftp; self.dirs=set()
    def persist(self,action):
        # Runs one operation, reconnecting and repeating it if the host drops the connection.
        for attempt in range(1,ATTEMPTS+1):
            try:
                if self.ftp is None: self.connect()
                return action()
            except Exception as error:
                if not dropped(error): raise
                if self.ftp is not None: self.ftp.close(); self.ftp=None
                if attempt==ATTEMPTS: raise
                print('Host dropped the connection; retrying',attempt,'of',ATTEMPTS-1,flush=True)
                time.sleep(2**attempt)
    def close(self):
        with contextlib.suppress(Exception): self.ftp.quit()
        self.ftp=None
    def reconnect(self):
        self.close(); self.persist(lambda: None)
    def read(self,path):
        def action():
            b=io.BytesIO()
            try: self.ftp.retrbinary('RETR '+path,b.write)
            except ftplib.error_perm as e:
                if str(e).startswith('550'): return None
                raise
            return b.getvalue()
        return self.persist(action)
    def mkdir(self,path):
        if path in self.dirs: return
        parent=str(PurePosixPath(path).parent)
        if parent not in {'/','.'}: self.mkdir(parent)
        try: self.ftp.mkd(path)
        except ftplib.error_perm:
            old=self.ftp.pwd(); self.ftp.cwd(path); self.ftp.cwd(old)
        self.dirs.add(path)
    def put(self,path,content):
        parent=str(PurePosixPath(path).parent); unfinished=[]
        def action():
            while unfinished: # Left by an attempt that was cut off; already gone if its rename succeeded.
                with contextlib.suppress(ftplib.error_perm): self.ftp.delete(unfinished[-1])
                unfinished.pop()
            self.mkdir(parent)
            temporary=parent+'/.xuverse-upload-'+secrets.token_hex(12)
            unfinished.append(temporary)
            self.ftp.storbinary('STOR '+temporary,io.BytesIO(content))
            self.ftp.rename(temporary,path)
        self.persist(action)
    def rename(self,source,target):
        attempts=[]
        def action():
            attempts.append(source)
            try: self.ftp.rename(source,target)
            except ftplib.error_perm:
                # A drop can hide a rename that worked; then the source no longer exists.
                if len(attempts)==1 or self.read(source) is not None: raise
        self.persist(action)
    def pointer(self,revision):
        tmp=self.root+'/.xuverse-active-next'
        self.put(tmp,(revision+'\n').encode()); self.rename(tmp,self.root+'/.xuverse-active')
        if self.read(self.root+'/.xuverse-active').decode().strip()!=revision: raise RuntimeError('Pointer verification failed')
    def backup_runtime(self,destination):
        destination.mkdir(parents=True,exist_ok=True)
        for name in ['.htaccess','config.local.php','xuverse-release.php','.xuverse-active']:
            data=self.read(self.root+'/'+name)
            if data is not None: (destination/name).write_bytes(data)
        def copy_tree(remote,local):
            local.mkdir(parents=True,exist_ok=True)
            for name,info in self.persist(lambda: list(self.ftp.mlsd(remote))):
                if name in {'.','..'}: continue
                if info['type']=='dir': copy_tree(remote+'/'+name,local/name)
                elif info['type']=='file': (local/name).write_bytes(self.read(remote+'/'+name))
        copy_tree(self.root+'/uploads',destination/'uploads')
        print('Private host config/upload backup:',destination)

def stage(host,revision,fail_after=0):
    target=host.root+'/.xuverse-releases/'+revision
    names=release_files(revision)
    manifest={'revision':revision,'files':{}}
    def upload_one(connection,name):
        content=blob(revision,name)
        if len(content)>10*1024*1024: raise RuntimeError('Host file limit exceeded: '+name)
        remote=target+'/'+name
        expected=hashlib.sha256(content).hexdigest()
        actual=connection.read(remote)
        if actual is None or hashlib.sha256(actual).hexdigest()!=expected:
            connection.put(remote,content)
            actual=connection.read(remote)
        if actual is None or hashlib.sha256(actual).hexdigest()!=expected: raise RuntimeError('Upload hash mismatch: '+name)
        return name,expected
    if fail_after:
        for name in names[:fail_after]: upload_one(host,name)
        raise RuntimeError('Intentional staging failure; active release has not changed')
    connections=[]; local=threading.local(); lock=threading.Lock()
    def upload(name):
        if not hasattr(local,'connection'):
            local.connection=Host(host.config)
            with lock: connections.append(local.connection)
        return upload_one(local.connection,name)
    try:
        with ThreadPoolExecutor(max_workers=UPLOADS) as pool:
            futures=[pool.submit(upload,name) for name in names]
            for i,future in enumerate(as_completed(futures),1):
                name,digest=future.result(); manifest['files'][name]=digest
                if i%25==0: print('Verified staged files:',i,'/',len(names),flush=True)
    finally:
        for connection in connections: connection.close()
    host.reconnect() # Long staged uploads can outlast the host's idle-control timeout.
    host.put(target+'/release.json',json.dumps(manifest).encode())
    host.put(target+'/.ready',revision.encode())
    return manifest

def committed_routers(revision):
    # Every router this repository shipped, up to and including the deployed revision.
    commits=run('git','rev-list','--full-history',revision,'--','scripts/release-router.php',capture=True).splitlines()
    present=[commit for commit in commits if run('git','ls-tree',commit,'--','scripts/release-router.php',capture=True)]
    return {blob(commit,'scripts/release-router.php') for commit in present}

def check_router(host,revision):
    # An active router may be replaced only when its exact bytes are recoverable from Git.
    existing=host.read(host.root+'/xuverse-release.php')
    active=(host.read(host.root+'/.xuverse-active') or b'').decode().strip()
    if existing is not None and active and existing not in committed_routers(revision):
        raise RuntimeError('The router on the host is not in the history of the revision being published; it was left unchanged. '
                           'SHA-256 '+hashlib.sha256(existing).hexdigest())
    return existing

def install_router(host,revision):
    # Both files are staged and read back before the atomic routing switch.
    router=blob(revision,'scripts/release-router.php')
    existing=check_router(host,revision)
    if existing!=router:
        live=host.root+'/xuverse-release.php'; upcoming=host.root+'/.xuverse-router-next'
        host.put(upcoming,router)
        if host.read(upcoming)!=router: raise RuntimeError('Router upload mismatch')
        host.rename(upcoming,live)
        if host.read(live)!=router:
            if existing is None: raise RuntimeError('Router verification failed')
            host.put(live,existing)
            if host.read(live)!=existing: raise RuntimeError('Router verification failed and the earlier router could not be restored')
            raise RuntimeError('Router verification failed; earlier router restored')
        print('Router updated' if existing is not None else 'Router installed',flush=True)
    rules=blob(revision,'scripts/hosting.htaccess')
    old=host.read(host.root+'/.htaccess')
    if old!=rules:
        host.put(host.root+'/.xuverse-original-htaccess',old or b'')
        host.put(host.root+'/.htaccess-next',rules)
        if host.read(host.root+'/.htaccess-next')!=rules: raise RuntimeError('Routing upload mismatch')
        # Until pointer activation, router serves the original root code.
        host.rename(host.root+'/.htaccess-next',host.root+'/.htaccess')

def main():
    p=argparse.ArgumentParser(); p.add_argument('--message',default='Publish XuVerse content'); p.add_argument('--prepare',action='store_true'); p.add_argument('--deploy',metavar='REVISION'); p.add_argument('--rollback',metavar='REVISION'); p.add_argument('--fail-after',type=int,default=0); p.add_argument('--config',type=Path,default=DEFAULT_CONFIG); p.add_argument('--reuse-backup',type=Path); args=p.parse_args()
    if not args.deploy and not args.rollback:
        source_exists = lambda name: (ROOT/name).is_file()
        assert_publishable(lambda name: (ROOT/name).read_bytes(),source_exists)
        # Git stores canonical text with LF. Hash and build those exact bytes on Windows too.
        for source in list((ROOT/'content').glob('*.json')) + list((ROOT/'content/writing').glob('*.md')):
            raw=source.read_bytes()
            normalized=raw.replace(b'\r\n',b'\n')
            if normalized!=raw: source.write_bytes(normalized)
        run(PHP,'scripts/build-content.php')
        validated_source = workspace_snapshot()
        run(PHP,'scripts/verify-content.php')
        assert_publishable(lambda name: (ROOT/name).read_bytes(),source_exists)
        assert_workspace_unchanged(validated_source,'during validation')
        changed=run('git','status','--porcelain','--untracked-files=all',capture=True).splitlines()
        # A staged deletion has no matching worktree or index path for git add.
        names=[line[3:] for line in changed if line[:2] != 'D ' and allowed(line[3:])]
        for name in names: run('git','add','--',name)
        assert_workspace_unchanged(validated_source,'during staging')
        assert_index_matches_workspace()
        staged=run('git','diff','--cached','--name-only',capture=True).splitlines()
        if any(not allowed(name) for name in staged): raise RuntimeError('Unrelated staged files; review staging before Publish')
        assert_public_paths(run('git','ls-files',capture=True).splitlines())
        if args.prepare: print('Validated and staged; no commit, push or deployment'); return
        assert_workspace_unchanged(validated_source,'before committing')
        if staged: run('git','commit','-m',args.message)
        assert_workspace_unchanged(validated_source,'during committing')
        committed_revision = run('git','rev-parse','HEAD',capture=True)
        assert_index_matches_workspace(committed_revision)
        committed_files = set(run('git','ls-tree','-r','--name-only',committed_revision,capture=True).splitlines())
        assert_publishable(lambda name: blob(committed_revision,name),lambda name: name in committed_files)
        (ROOT/'.xuverse-local-revision').write_text(committed_revision+'\n')
        assert_workspace_unchanged(validated_source,'before pushing to GitHub')
        run('git','push','origin',committed_revision+':main')
    revision=run('git','rev-parse',args.rollback or args.deploy or 'HEAD',capture=True)
    if len(revision)!=40: raise RuntimeError('Expected full commit SHA')
    revision_files = set(run('git','ls-tree','-r','--name-only',revision,capture=True).splitlines())
    assert_publishable(lambda name: blob(revision, name),lambda name: name in revision_files)
    # Private admin/includes modules are loaded by PHP; they are not HTTP routes.
    assert_public_paths(name for name in release_files(revision) if not name.startswith('admin/includes/'))
    manifest=json.loads(blob(revision,'content/manifest.json'))
    for name,digest in manifest['files'].items():
        if hashlib.sha256(blob(revision,name)).hexdigest()!=digest:
            raise RuntimeError('Committed canonical content hash mismatch: '+name)
    # Deploy only a revision confirmed at origin/main, or a retained ancestor for rollback.
    remote=run('git','ls-remote','origin','refs/heads/main',capture=True).split()[0]
    if not args.rollback and remote!=revision: raise RuntimeError('GitHub main does not match requested revision')
    config=json.loads(args.config.read_text()); host=Host(config)
    try:
        previous=(host.read(host.root+'/.xuverse-active') or b'').decode().strip()
        if args.rollback:
            ready=host.read(host.root+'/.xuverse-releases/'+revision+'/.ready')
            if ready!=revision.encode(): raise RuntimeError('Rollback target is not a complete retained release')
            manifest=json.loads(host.read(host.root+'/.xuverse-releases/'+revision+'/release.json'))
            connections=[]; local=threading.local(); lock=threading.Lock()
            def verify(item):
                if not hasattr(local,'connection'):
                    local.connection=Host(config)
                    with lock: connections.append(local.connection)
                name,digest=item; actual=local.connection.read(host.root+'/.xuverse-releases/'+revision+'/'+name)
                if actual is None or hashlib.sha256(actual).hexdigest()!=digest: raise RuntimeError('Rollback target hash mismatch')
            try:
                with ThreadPoolExecutor(max_workers=UPLOADS) as pool: list(pool.map(verify,manifest['files'].items()))
            finally:
                for connection in connections: connection.close()
            host.reconnect()
            host.pointer(revision)
        else:
            backup=Path.home()/'.codex/private-backups'/('xuverse-host-'+datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%dT%H%M%SZ'))
            if not previous:
                if args.reuse_backup:
                    if not (args.reuse_backup/'uploads').is_dir(): raise RuntimeError('Incomplete prior backup')
                    for name in ['.htaccess','config.local.php']:
                        if (args.reuse_backup/name).read_bytes()!=host.read(host.root+'/'+name): raise RuntimeError('Host changed since prior backup')
                    print('Reusing the explicitly selected private pre-release backup:',args.reuse_backup,flush=True)
                else: host.backup_runtime(backup)
            else:
                backup.mkdir(parents=True,exist_ok=True); (backup/'previous-release.txt').write_text(previous+'\n')
                installed=host.read(host.root+'/xuverse-release.php')
                if installed is not None: (backup/'xuverse-release.php').write_bytes(installed)
                print('Private copy of the active router:',backup,flush=True)
            check_router(host,revision) # Stop before the long upload if the router cannot be updated.
            stage(host,revision,args.fail_after); install_router(host,revision); host.pointer(revision)
        receipt={'revision':revision,'previous_revision':previous,'activated_at':datetime.datetime.now(datetime.timezone.utc).isoformat(timespec='seconds'),'content_sha256':json.loads(blob(revision,'content/manifest.json'))['content_sha256'],'activation':'FTPS pointer read-back passed','live_http_verification':'pending browser acceptance'}
        (ROOT/'output').mkdir(exist_ok=True); (ROOT/'output/publish-receipt.json').write_text(json.dumps(receipt,indent=2))
        print(json.dumps(receipt,indent=2)); print('Verify release.json and rendered pages in the authorised browser before claiming publication success.')
    finally: host.close()

if __name__=='__main__':
    try: main()
    except Exception as error:
        print('Publish stopped:',type(error).__name__,str(error),file=sys.stderr); sys.exit(1)
