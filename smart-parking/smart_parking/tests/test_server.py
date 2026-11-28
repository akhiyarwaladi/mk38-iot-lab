"""Real HTTP/SQLite checks for the local teaching server; no payment provider."""
import importlib.util
from contextlib import closing
import json
from pathlib import Path
import sqlite3
import tempfile
import threading
import unittest
from urllib.error import HTTPError
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('demo', ROOT/'server/server_demo.py')
demo = importlib.util.module_from_spec(spec); spec.loader.exec_module(demo)


class ServerTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.path = Path(self.temp.name)/'test.sqlite'
        self.start()

    def start(self):
        self.server = demo.make_server('127.0.0.1', 0, self.path)
        self.thread = threading.Thread(target=self.server.serve_forever, daemon=True)
        self.thread.start()
        self.base = 'http://127.0.0.1:'+str(self.server.server_port)

    def stop(self):
        self.server.shutdown(); self.server.server_close(); self.thread.join()

    def tearDown(self): self.stop(); self.temp.cleanup()

    def req(self, path, body=None):
        request = Request(self.base+path, data=None if body is None else json.dumps(body).encode(),
            headers={'Content-Type':'application/json'})
        try:
            with urlopen(request, timeout=5) as r: return r.status, json.load(r)
        except HTTPError as r: return r.code, json.load(r)

    def create(self, boot='test-01'):
        status,row = self.req('/api/sessions',{'device_id':'kelompok-01','boot_id':boot})
        self.assertEqual(status,201); return row['id']

    def test_health(self): self.assertEqual(self.req('/health')[1]['mode'],'demo_local')
    def test_missing(self): self.assertEqual(self.req('/api/sessions/9999')[0],404)
    def test_create_pending(self):
        n=self.create(); self.assertEqual(self.req(f'/api/sessions/{n}')[1]['status'],'pending')
    def test_create_idempotent(self):
        n=self.create(); status,r=self.req('/api/sessions',{'device_id':'kelompok-01','boot_id':'test-01'})
        self.assertEqual((status,r['id']),(200,n))
    def test_invalid_identifiers(self):
        self.assertEqual(self.req('/api/sessions',{'device_id':'<x>','boot_id':'abc'})[0],422)
    def test_wrong_amounts(self):
        n=self.create()
        for value in [0,999,1001,'1000',True,1000.0]:
            self.assertEqual(self.req(f'/api/sessions/{n}/pay',{'amount':value})[0],422)
        self.assertEqual(self.req(f'/api/sessions/{n}')[1]['status'],'pending')
    def test_payment(self):
        n=self.create(); status,r=self.req(f'/api/sessions/{n}/pay',{'amount':1000})
        self.assertEqual((status,r['status'],r['amount'],r['currency']),(200,'paid',1000,'IDR'))
    def test_double_payment_one_event(self):
        n=self.create()
        for _ in range(2): self.assertEqual(self.req(f'/api/sessions/{n}/pay',{'amount':1000})[0],200)
        with closing(sqlite3.connect(self.path)) as c: self.assertEqual(c.execute('SELECT COUNT(*) FROM events').fetchone()[0],1)
    def test_unpaid_close_rejected(self):
        n=self.create(); self.assertEqual(self.req(f'/api/sessions/{n}/close',{})[0],409)
    def test_close_and_replay(self):
        n=self.create(); self.req(f'/api/sessions/{n}/pay',{'amount':1000})
        self.assertEqual(self.req(f'/api/sessions/{n}/close',{})[1]['status'],'closed')
        self.assertEqual(self.req(f'/api/sessions/{n}/pay',{'amount':1000})[0],409)
        other=self.create('boot-02'); self.assertEqual(self.req(f'/api/sessions/{other}')[1]['status'],'pending')
    def test_expired(self):
        n=self.create()
        with closing(sqlite3.connect(self.path)) as c:
            c.execute('UPDATE sessions SET created_at=0 WHERE id=?',(n,)); c.commit()
        self.assertEqual(self.req(f'/api/sessions/{n}/pay',{'amount':1000})[0],409)
        self.assertEqual(self.req(f'/api/sessions/{n}')[1]['status'],'expired')
    def test_restart_persistence(self):
        n=self.create(); self.stop(); self.start()
        self.assertEqual(self.req(f'/api/sessions/{n}')[1]['status'],'pending')
    def test_browser_page(self):
        n=self.create()
        with urlopen(self.base+f'/p/{n}') as r:self.assertIn('Tandai lunas'.encode(),r.read())
    def test_browser_payment(self):
        n=self.create()
        with urlopen(Request(self.base+f'/p/{n}/pay',data=b'')) as r:
            self.assertEqual(r.status,200);self.assertIn(b'<strong>paid</strong>',r.read())


if __name__ == '__main__': unittest.main(verbosity=2)
