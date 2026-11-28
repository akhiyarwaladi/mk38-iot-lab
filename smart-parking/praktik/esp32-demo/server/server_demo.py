"""Local payment simulator for the Chapter 7 lab. No payment provider is called."""
import argparse
from contextlib import contextmanager
import html
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import json
from pathlib import Path
import re
import sqlite3
import time

PRICE = 1000


def make_server(host, port, path, ttl=600):
    path = Path(path).resolve()
    path.parent.mkdir(parents=True, exist_ok=True)
    @contextmanager
    def db():
        conn = sqlite3.connect(path, timeout=10)
        conn.row_factory = sqlite3.Row
        try:
            with conn: yield conn
        finally: conn.close()
    with db() as conn:
        conn.executescript('''
        CREATE TABLE IF NOT EXISTS sessions (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          device_id TEXT NOT NULL, boot_id TEXT NOT NULL,
          status TEXT NOT NULL DEFAULT 'pending', amount INTEGER NOT NULL DEFAULT 0,
          currency TEXT NOT NULL DEFAULT 'IDR', created_at REAL NOT NULL,
          paid_at REAL, closed_at REAL, UNIQUE(device_id,boot_id));
        CREATE TABLE IF NOT EXISTS events (
          id INTEGER PRIMARY KEY AUTOINCREMENT, session_id INTEGER NOT NULL,
          kind TEXT NOT NULL, created_at REAL NOT NULL, UNIQUE(session_id,kind));
        ''')

    class Handler(BaseHTTPRequestHandler):
        def respond(self, code, data, mime='application/json'):
            payload = json.dumps(data).encode() if mime == 'application/json' else data.encode()
            self.send_response(code)
            self.send_header('Content-Type', mime+'; charset=utf-8')
            self.send_header('Content-Length', str(len(payload)))
            self.send_header('Cache-Control', 'no-store')
            self.end_headers(); self.wfile.write(payload)

        def input_json(self):
            length = int(self.headers.get('Content-Length', '0'))
            if not 0 <= length <= 4096: raise ValueError('Body terlalu panjang')
            data = json.loads(self.rfile.read(length) or b'{}')
            if not isinstance(data, dict): raise ValueError('Objek JSON diperlukan')
            return data

        def session(self, conn, number):
            conn.execute("UPDATE sessions SET status='expired' WHERE id=? AND status='pending' AND created_at<?", (number,time.time()-ttl))
            row = conn.execute('SELECT * FROM sessions WHERE id=?', (number,)).fetchone()
            return dict(row) if row else None

        def do_GET(self):
            if self.path == '/health': return self.respond(200, {'status': 'ok', 'mode': 'demo_local'})
            match = re.fullmatch(r'/api/sessions/(\d+)', self.path)
            if match:
                with db() as conn: row = self.session(conn, int(match[1]))
                return self.respond(200 if row else 404, row or {'error': 'Sesi tidak ditemukan'})
            if self.path == '/':
                with db() as conn: rows = conn.execute('SELECT * FROM sessions ORDER BY id DESC LIMIT 20').fetchall()
                items = ''.join(f'<tr><td><a href="/p/{r["id"]}">{r["id"]}</a></td><td>{html.escape(r["device_id"])}</td><td>{r["status"]}</td><td>{r["amount"]}</td></tr>' for r in rows)
                return self.respond(200, self.page('<h1>Smart Parking</h1><p>Demo pembayaran lokal. Tidak ada uang yang ditransfer.</p><p>Klik ID sesi setelah menekan tombol masuk di Wokwi.</p><table><tr><th>ID</th><th>Perangkat</th><th>Status</th><th>Nominal demo</th></tr>'+items+'</table>'), 'text/html')
            match = re.fullmatch(r'/p/(\d+)', self.path)
            if match:
                number = int(match[1])
                with db() as conn: row = self.session(conn, number)
                if not row: return self.respond(404, {'error': 'Sesi tidak ditemukan'})
                content = f'<h1>Sesi {number}</h1><p>DEMO LOKAL, tanpa transaksi pembayaran.</p><p>Perangkat: {html.escape(row["device_id"])}</p><p>Status: <strong>{row["status"]}</strong></p><p>Nominal latihan: Rp 1.000</p>'
                if row['status'] == 'pending':
                    content += f'<form method="post" action="/p/{number}/pay"><button>Tandai lunas (simulasi)</button></form>'
                content += '<p><a href="">Perbarui status</a> · <a href="/">Semua sesi</a></p>'
                return self.respond(200, self.page(content), 'text/html')
            return self.respond(404, {'error': 'Route tidak ditemukan'})

        @staticmethod
        def page(content):
            return '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Smart Parking Demo</title><style>body{font:18px system-ui;max-width:850px;margin:40px auto;padding:0 20px;color:#18324b}td,th{padding:12px;border-bottom:1px solid #bbb;text-align:left}button{font:inherit;padding:14px;cursor:pointer}a{color:#174c83}</style><main>'+content+'</main></html>'

        def do_POST(self):
            try:
                browser = re.fullmatch(r'/p/(\d+)/pay', self.path)
                data = {} if browser else self.input_json()
                if self.path == '/api/sessions':
                    device, boot = data.get('device_id'), data.get('boot_id')
                    if not all(isinstance(v,str) and re.fullmatch(r'[A-Za-z0-9_-]{1,40}',v) for v in (device,boot)):
                        return self.respond(422, {'error': 'device_id/boot_id tidak valid'})
                    with db() as conn:
                        existing = conn.execute('SELECT id FROM sessions WHERE device_id=? AND boot_id=?',(device,boot)).fetchone()
                        if existing: row = self.session(conn, existing['id'])
                        else:
                            cursor = conn.execute('INSERT INTO sessions(device_id,boot_id,created_at) VALUES(?,?,?)',(device,boot,time.time()))
                            row = self.session(conn, cursor.lastrowid)
                    return self.respond(200 if existing else 201, row)
                match = browser or re.fullmatch(r'/api/sessions/(\d+)/(pay|close)', self.path)
                if not match: return self.respond(404, {'error': 'Route tidak ditemukan'})
                number = int(match[1]); action = 'pay' if browser else match[2]
                with db() as conn:
                    conn.execute('BEGIN IMMEDIATE')
                    row = self.session(conn, number)
                    if not row: return self.respond(404, {'error': 'Sesi tidak ditemukan'})
                    if action == 'pay':
                        amount = PRICE if browser else data.get('amount')
                        if type(amount) is not int or amount != PRICE:
                            return self.respond(422, {'error': 'Nominal harus integer 1000'})
                        if row['status'] not in ('pending','paid'):
                            return self.respond(409, {'error': 'Sesi sudah berakhir'})
                        conn.execute("UPDATE sessions SET status='paid',amount=?,paid_at=COALESCE(paid_at,?) WHERE id=?",(PRICE,time.time(),number))
                    else:
                        if row['status'] not in ('paid','closed'):
                            return self.respond(409, {'error': 'Sesi belum lunas'})
                        conn.execute("UPDATE sessions SET status='closed',closed_at=COALESCE(closed_at,?) WHERE id=?",(time.time(),number))
                    conn.execute('INSERT OR IGNORE INTO events(session_id,kind,created_at) VALUES(?,?,?)',(number,action,time.time()))
                    row = self.session(conn, number)
                if browser:
                    self.send_response(303); self.send_header('Location',f'/p/{number}'); self.send_header('Content-Length','0'); self.end_headers()
                else: self.respond(200,row)
            except (ValueError, UnicodeError) as error:
                self.respond(400, {'error': str(error)})

    return ThreadingHTTPServer((host,port), Handler)


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--port', type=int, default=8765)
    parser.add_argument('--db', type=Path, default=Path(__file__).with_name('demo.sqlite'))
    parser.add_argument('--ttl', type=int, default=600)
    args = parser.parse_args()
    server = make_server('127.0.0.1', args.port, args.db, args.ttl)
    print(f'DEMO LOKAL http://localhost:{args.port} | SQLite: {args.db.resolve()}', flush=True)
    try: server.serve_forever()
    except KeyboardInterrupt: pass
    finally: server.server_close()
