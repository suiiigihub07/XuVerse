"""Router installation checks for publish.py. Run: python -m unittest discover -s scripts -p "test_*.py"
Uses a temporary Git repository and an in-memory host; it never contacts GitHub or hosting.
"""
from pathlib import Path
import importlib.util, subprocess, tempfile, unittest

SPEC = importlib.util.spec_from_file_location('publish', Path(__file__).with_name('publish.py'))
publish = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(publish)

LIVE = '/htdocs/xuverse-release.php'
RULES = b'RewriteEngine On\n'
OLDEST, OLD, NEW = b'<?php // router 1\n', b'<?php // router 2\n', b'<?php // router 3\n'

class MemoryHost:
    root = '/htdocs'
    def __init__(self, files):
        self.files = dict(files)
        self.ftp = self
        self.live_history = []
        self.corrupt_upload = False   # every upload arrives damaged
        self.corrupt_switch = False   # the first switch to a new live router is damaged
    def read(self, path): return self.files.get(path)
    def put(self, path, content):
        self.store(path, content + b'damaged' if self.corrupt_upload else content)
    def rename(self, source, target):
        content = self.files.pop(source)
        if target == LIVE and self.corrupt_switch:
            self.corrupt_switch = False
            content += b'damaged'
        self.store(target, content)
    def store(self, path, content):
        self.files[path] = content
        if path == LIVE: self.live_history.append(content)

class RouterTest(unittest.TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        original = publish.ROOT
        self.addCleanup(setattr, publish, 'ROOT', original)
        publish.ROOT = Path(folder.name)
        self.git('init', '-q')
        (publish.ROOT/'scripts').mkdir()
        (publish.ROOT/'scripts/hosting.htaccess').write_bytes(RULES)
        self.revisions = [self.commit(router) for router in (OLDEST, OLD, NEW)]
    def git(self, *args):
        return subprocess.check_output(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.invalid',
                                        '-c', 'commit.gpgsign=false', '-c', 'core.autocrlf=false', *args],
                                       cwd=publish.ROOT, text=True).strip()
    def commit(self, router):
        (publish.ROOT/'scripts/release-router.php').write_bytes(router)
        self.git('add', '.')
        self.git('commit', '-q', '-m', 'router')
        return self.git('rev-parse', 'HEAD')
    def host(self, router, active=True):
        files = {'/htdocs/.htaccess': RULES}
        if router is not None: files[LIVE] = router
        if active: files['/htdocs/.xuverse-active'] = b'a'*40 + b'\n'
        return MemoryHost(files)

    def test_replaces_any_router_committed_earlier(self):
        for earlier in (OLDEST, OLD):
            with self.subTest(earlier=earlier):
                host = self.host(earlier)
                publish.install_router(host, self.revisions[-1])
                self.assertEqual(host.live_history, [NEW])

    def test_keeps_an_unknown_active_router(self):
        host = self.host(b'<?php // edited on the host\n')
        with self.assertRaisesRegex(RuntimeError, 'not in the history of the revision'):
            publish.install_router(host, self.revisions[-1])
        self.assertEqual(host.live_history, [])

    def test_keeps_a_router_newer_than_the_deployed_revision(self):
        host = self.host(NEW)
        with self.assertRaisesRegex(RuntimeError, 'not in the history of the revision'):
            publish.install_router(host, self.revisions[1])
        self.assertEqual(host.live_history, [])

    def test_leaves_a_current_router_alone(self):
        host = self.host(NEW)
        publish.install_router(host, self.revisions[-1])
        self.assertEqual(host.live_history, [])

    def test_installs_the_first_router(self):
        host = self.host(None, active=False)
        publish.install_router(host, self.revisions[-1])
        self.assertEqual(host.live_history, [NEW])

    def test_damaged_upload_never_reaches_the_live_router(self):
        host = self.host(OLD)
        host.corrupt_upload = True
        with self.assertRaisesRegex(RuntimeError, 'Router upload mismatch'):
            publish.install_router(host, self.revisions[-1])
        self.assertEqual(host.live_history, [])

    def test_restores_the_earlier_router_when_the_switch_is_damaged(self):
        host = self.host(OLD)
        host.corrupt_switch = True
        with self.assertRaisesRegex(RuntimeError, 'earlier router restored'):
            publish.install_router(host, self.revisions[-1])
        self.assertEqual(host.read(LIVE), OLD)

    def test_unknown_router_is_reported_before_staging(self):
        host = self.host(b'<?php // edited on the host\n')
        before = dict(host.files)
        with self.assertRaisesRegex(RuntimeError, 'not in the history of the revision'):
            publish.check_router(host, self.revisions[-1])
        self.assertEqual(host.files, before)

if __name__ == '__main__': unittest.main()
