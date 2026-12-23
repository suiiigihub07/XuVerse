"""Dropped-connection checks for publish.py. Run: python -m unittest discover -s scripts -p "test_*.py"
Uses an in-memory FTP server; it never contacts GitHub or hosting.
"""
from pathlib import Path
from unittest import mock
import ftplib, importlib.util, ssl, unittest

SPEC = importlib.util.spec_from_file_location('publish', Path(__file__).with_name('publish.py'))
publish = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(publish)

CONFIG = {'host': 'ftp.invalid', 'user': 'user', 'password': 'test-only', 'root': '/htdocs'}
RESET = ConnectionResetError(10054, 'forcibly closed by the remote host')

class Server:
    """Files that outlive connections, plus the failures still to come, as (command, moment, error)."""
    def __init__(self):
        self.files, self.failures, self.logins = {}, [], 0
    def fail(self, command, moment='before', error=RESET, times=1):
        self.failures += [(command, moment, error)] * times

class Connection:
    server = None
    def __init__(self, context=None, timeout=None): self.alive = True
    def run(self, command, action):
        if not self.alive: raise EOFError
        for moment in ('before', 'after'):
            if moment == 'after': result = action()
            for failure in self.server.failures:
                if failure[:2] == (command, moment):
                    self.server.failures.remove(failure)
                    self.alive = False
                    raise failure[2]
        return result
    def connect(self, host, port): self.run('connect', lambda: None)
    def login(self, user, password):
        def action(): self.server.logins += 1
        self.run('login', action)
    def prot_p(self): pass
    def quit(self): self.alive = False
    def close(self): self.alive = False
    def mkd(self, path): self.run('mkd', lambda: None)
    def retrbinary(self, command, callback):
        path = command[5:]
        def action():
            if path not in self.server.files: raise ftplib.error_perm('550 No such file')
            return self.server.files[path]
        try: data = self.run('read', action)
        except ConnectionError:
            callback(self.server.files.get(path, b'')[:3]) # Part of the file arrives before the drop.
            raise
        callback(data)
    def delete(self, path):
        def action():
            if self.server.files.pop(path, None) is None: raise ftplib.error_perm('550 No such file')
        self.run('delete', action)
    def storbinary(self, command, stream):
        self.run('store', lambda: self.server.files.__setitem__(command[5:], stream.read()))
    def rename(self, source, target):
        def action():
            if source not in self.server.files: raise ftplib.error_perm('550 No such file')
            self.server.files[target] = self.server.files.pop(source)
        self.run('rename', action)

class ConnectionTest(unittest.TestCase):
    def setUp(self):
        self.server = Server()
        fake = type('FakeFTP', (Connection,), {'server': self.server})
        for patch in (mock.patch.object(publish.ftplib, 'FTP_TLS', fake),
                      mock.patch.object(publish.time, 'sleep')):
            patch.start(); self.addCleanup(patch.stop)

    def test_first_connection_is_retried(self):
        self.server.fail('connect')
        publish.Host(CONFIG)
        self.assertEqual(self.server.logins, 1)

    def test_dropped_read_is_retried_without_repeating_partial_bytes(self):
        self.server.files['/htdocs/a'] = b'content'
        host = publish.Host(CONFIG)
        self.server.fail('read', 'after')
        self.assertEqual(host.read('/htdocs/a'), b'content')
        self.assertEqual(self.server.logins, 2)

    def test_missing_file_is_still_reported_as_missing(self):
        self.assertIsNone(publish.Host(CONFIG).read('/htdocs/none'))
        self.assertEqual(self.server.logins, 1)

    def test_missing_file_is_reported_after_a_dropped_read(self):
        host = publish.Host(CONFIG)
        self.server.fail('read')
        self.assertIsNone(host.read('/htdocs/none'))
        self.assertEqual(self.server.logins, 2)

    def test_dropped_upload_is_retried(self):
        for command in ('mkd', 'store', 'rename'):
            for moment in ('before', 'after'):
                with self.subTest(command=command, moment=moment):
                    self.server.files.clear()
                    host = publish.Host(CONFIG)
                    self.server.fail(command, moment)
                    host.put('/htdocs/a', b'content')
                    self.assertEqual(self.server.files, {'/htdocs/a': b'content'}) # No temporary files left.
                    self.assertEqual(self.server.failures, [])

    def test_server_closing_the_session_is_retried(self):
        host = publish.Host(CONFIG)
        self.server.fail('store', error=ftplib.error_temp('421 Timeout'))
        host.put('/htdocs/a', b'content')
        self.assertEqual(self.server.files['/htdocs/a'], b'content')

    def test_rename_is_retried_whether_or_not_it_took_effect(self):
        for moment in ('before', 'after'):
            with self.subTest(moment=moment):
                self.server.files = {'/htdocs/next': b'new', '/htdocs/live': b'old'}
                host = publish.Host(CONFIG)
                self.server.fail('rename', moment)
                host.rename('/htdocs/next', '/htdocs/live')
                self.assertEqual(self.server.files, {'/htdocs/live': b'new'})

    def test_rename_of_a_file_that_never_existed_fails(self):
        with self.assertRaises(ftplib.error_perm):
            publish.Host(CONFIG).rename('/htdocs/next', '/htdocs/live')

    def test_pointer_switch_survives_a_drop(self):
        host = publish.Host(CONFIG)
        self.server.fail('rename', 'after', times=2)
        host.pointer('a' * 40)
        self.assertEqual(self.server.files['/htdocs/.xuverse-active'], b'a' * 40 + b'\n')

    def test_repeated_drops_stop_with_the_original_error(self):
        host = publish.Host(CONFIG)
        self.server.fail('store', times=50)
        with self.assertRaises(ConnectionResetError):
            host.put('/htdocs/a', b'content')
        self.assertEqual(self.server.logins, publish.ATTEMPTS)
        self.assertNotIn('/htdocs/a', self.server.files)

    def test_refused_login_is_not_retried(self):
        self.server.fail('login', error=ftplib.error_perm('530 Login incorrect'), times=2)
        with self.assertRaises(ftplib.error_perm):
            publish.Host(CONFIG)
        self.assertEqual(len(self.server.failures), 1)

    def test_untrusted_certificate_is_not_retried(self):
        self.server.fail('login', error=ssl.SSLCertVerificationError('untrusted'), times=2)
        with self.assertRaises(ssl.SSLCertVerificationError):
            publish.Host(CONFIG)
        self.assertEqual(len(self.server.failures), 1)

if __name__ == '__main__': unittest.main()
