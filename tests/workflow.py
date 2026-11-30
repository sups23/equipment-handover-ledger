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


class LedgerServer(unittest.TestCase):
    pilot = False
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        db_path = str(Path(temp.name) / "test.sqlite")
        env = {**os.environ, "DB_DATABASE": db_path}
        self.env = env
        setup_args = ["php", "setup.php"] + (["--pilot"] if self.pilot else [])
        subprocess.run(setup_args, cwd=ROOT, env=env, check=True, stdout=subprocess.DEVNULL)
        self.db = sqlite3.connect(db_path)
        self.addCleanup(self.db.close)
        if not self.pilot:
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


class LedgerWorkflow(LedgerServer):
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


class ClubPilot(LedgerServer):
    pilot = True

    def provision(self, *args):
        return subprocess.check_output(["php", "provision.php", *args], env=self.env, cwd=ROOT, text=True)

    def account(self, club, role, name):
        receipt = self.provision("add-member", str(club), role, name, name.lower())
        return re.search(r"^Password: (.+)$", receipt, re.M)[1]

    def test_credentials_catalogue_and_accountable_handover(self):
        self.assertEqual("Created club 1", self.provision("create-club", "Birding Club").strip())
        custodian = self.account(1, "custodian", "Morgan")
        borrower = self.account(1, "borrower", "Clare")
        self.assertEqual("Created club 2", self.provision("create-club", "Harbour Club").strip())
        outsider = self.account(2, "custodian", "Robin")
        self.assertNotIn("Morgan", self.get("/"))
        self.denied(404, self.post, "/identity", member_id=1)
        self.denied(403, self.post, "/kits", name="Hidden", contents="1 Camera")
        self.assertIn("Check your username and password", self.post("/login", username="morgan", password="bad"))
        home = self.post("/login", username="MORGAN", password=custodian)
        self.assertIn("Birding Club", home)
        self.assertNotIn("Harbour Club", home)
        self.assertIn("distinct label", self.post("/kits", name="Scope", contents="1 Strap\n2 strap"))
        self.assertEqual(0, self.db.execute("select count(*) from kits").fetchone()[0])
        self.assertIn("Optics kit", self.post("/kits", name="Optics kit", contents="1 Spotting scope\n2 Rain covers"))
        self.post("/kits/1/checkout", borrower_id=2)
        self.post("/logout")
        self.denied(403, self.get, "/loans/1")
        self.post("/login", username="robin", password=outsider)
        self.denied(404, self.get, "/loans/1")
        self.assertNotIn("Optics kit", self.get("/"))
        self.post("/logout")
        self.post("/login", username="clare", password=borrower)
        self.denied(403, self.post, "/kits", name="Wrong role", contents="1 Camera")
        self.assertIn("Borrower confirmed contents", self.post("/loans/1/confirm"))
        self.assertEqual([("Morgan",),("Clare",)], self.db.execute(
            "select name from events join members on actor_id=members.id order by events.id").fetchall())
        # A different installation can reuse integer member IDs. The session must expire at that boundary.
        self.db.execute("update installation set instance_key='replacement'")
        self.db.commit()
        self.denied(403, self.get, "/loans/1")
        self.assertIn("Sign in", self.get("/"))

    def test_pilot_setup_cannot_reenable_demo_switcher(self):
        result = subprocess.run(["php","setup.php"], cwd=ROOT, env=self.env, capture_output=True)
        self.assertNotEqual(0, result.returncode)
        self.assertEqual("pilot", self.db.execute("select mode from installation").fetchone()[0])
        self.assertEqual(0, self.db.execute("select count(*) from members").fetchone()[0])
        self.denied(404, self.post, "/identity", member_id=1)


if __name__ == "__main__":
    unittest.main(verbosity=2)
