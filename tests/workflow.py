"""Run against a fresh SQLite database over Laravel's public HTTP routes."""
import http.cookiejar
import os
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class LedgerWorkflow(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        db_path = str(Path(temp.name) / "test.sqlite")
        env = {**os.environ, "DB_DATABASE": db_path}
        subprocess.run(["php", "setup.php"], cwd=ROOT, env=env, check=True, stdout=subprocess.DEVNULL)
        self.db = sqlite3.connect(db_path)
        self.addCleanup(self.db.close)
        self.db.execute("insert into members values(5,1,'Kai','borrower')")
        self.db.commit()
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        self.origin = f"http://127.0.0.1:{port}"
        self.browser = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.server = subprocess.Popen(["php","-S", f"127.0.0.1:{port}", "-t", "public"], cwd=ROOT, env=env,
                                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        self.addCleanup(self.stop_server)
        for attempt in range(60):
            try:
                home = self.get("/")
                break
            except urllib.error.URLError:
                if attempt == 59:
                    raise
                time.sleep(0.05)
        self.token = re.search(r'name="_token" value="([^"]+)"', home).group(1)

    def stop_server(self):
        self.server.terminate()
        self.server.wait(timeout=3)

    def get(self, path):
        with self.browser.open(self.origin + path, timeout=5) as response:
            return response.read().decode()

    def post(self, path, **values):
        body = urllib.parse.urlencode({"_token": self.token, **values}).encode()
        with self.browser.open(self.origin + path, body, timeout=5) as response:
            html = response.read().decode()
        token = re.search(r'name="_token" value="([^"]+)"', html)
        if token:
            self.token = token.group(1)
        return html

    def denied(self, expected, fn, *args, **kwargs):
        with self.assertRaises(urllib.error.HTTPError) as failure:
            fn(*args, **kwargs)
        self.assertEqual(expected, failure.exception.code)

    def test_snapshot_and_discrepancy(self):
        self.post("/identity", member_id=1)
        self.assertIn("Handover #1", self.post("/kits/1/checkout", borrower_id=2))
        self.denied(409, self.post, "/kits/1/checkout", borrower_id=2)
        self.post("/kits/1/catalogue", **{"counts[Camera]": 1, "counts[Battery]": 1})
        self.denied(403, self.post, "/loans/1/confirm")
        self.post("/identity", member_id=2)
        self.assertIn("Borrower confirmed contents", self.post("/loans/1/confirm"))
        self.denied(409, self.post, "/loans/1/confirm")
        self.post("/identity", member_id=1)
        self.denied(422, self.post, "/loans/1/return", **{"counts[Camera]": 1})
        html = self.post("/loans/1/return", **{"counts[Camera]": 1, "counts[Battery]": 1})
        self.assertIn("Discrepancy recorded at return", html)
        self.assertIn("Battery</th><td>2</td><td>1</td>", html)
        self.denied(422, self.post, "/loans/1/resolve", reason=" ")
        final = self.post("/loans/1/resolve", reason="Battery replaced")
        self.assertIn("Resolved: Battery replaced", final)
        self.assertIn("Closed", final)
        self.assertEqual(4, self.db.execute("select count(*) from events").fetchone()[0])
        self.assertIn("Handover #2", self.post("/kits/1/checkout", borrower_id=2))

    def test_isolation_and_full_return(self):
        self.post("/identity", member_id=1)
        self.denied(404, self.post, "/kits/1/checkout", borrower_id=4)
        self.post("/kits/1/checkout", borrower_id=2)
        for member in (3, 4, 5):
            self.post("/identity", member_id=member)
            self.denied(404, self.get, "/loans/1")
            self.denied(404, self.post, "/loans/1/confirm")
        self.assertEqual(1, self.db.execute("select count(*) from events").fetchone()[0])
        self.post("/identity", member_id=2)
        self.post("/loans/1/confirm")
        self.post("/identity", member_id=1)
        self.assertIn("Returned in full", self.post("/loans/1/return", **{"counts[Camera]": 1, "counts[Battery]": 2}))
        self.denied(409, self.post, "/loans/1/resolve", reason="Stale tab")


if __name__ == "__main__":
    unittest.main(verbosity=2)
