"""Offline regression tests for upgrading an old LaraHome environment."""
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path


class EnvironmentTest(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name)
        self.original = self.root / 'live'
        self.original.write_text(
            'APP_KEY=base64:fixture\nAPP_ENV=prod\nAPP_DEBUG=true\n'
            'DB_DATABASE=test\nDB_USERNAME=test\nDB_PASSWORD="a=b # c"\n'
            'EVENT_API_ID=fixture\nEVENT_API_KEY=fixture\nMQTT_USER=legacy\n'
        )

    def upgrade(self, source, destination):
        return subprocess.run([
            sys.executable, str(Path(__file__).parent / 'files/environment.py'),
            str(source), str(destination), 'example.test', '8087',
        ], capture_output=True)

    def test_preserves_secrets_and_reuses_reverb_credentials(self):
        first, second = self.root / 'first', self.root / 'second'
        before = self.original.read_bytes()
        self.assertEqual(self.upgrade(self.original, first).returncode, 0)
        self.assertEqual(self.original.read_bytes(), before)
        self.assertEqual(first.stat().st_mode & 0o777, 0o600)
        self.assertEqual(self.upgrade(first, second).returncode, 0)
        self.assertEqual(first.read_bytes(), second.read_bytes())
        values = dict(line.split('=', 1) for line in first.read_text().splitlines())
        self.assertEqual(values['APP_KEY'], 'base64:fixture')
        self.assertEqual(values['DB_PASSWORD'], '"a=b # c"')
        self.assertEqual(values['APP_DEBUG'], 'false')
        self.assertEqual(values['MQTT_USERNAME'], 'legacy')
        self.assertNotIn('EVENT_API_KEY', values)
        self.assertNotIn('EVENT_API_ID', values)
        self.assertEqual(values['MQTT_INCOMING_TOPIC'], 'mysensors-out')
        self.assertEqual(values['BROADCAST_DRIVER'], '"null"')
        self.assertEqual(len(values['REVERB_APP_SECRET']), 64)

    def test_rejects_missing_key_and_existing_destination(self):
        dest = self.root / 'dest'
        dest.write_text('keep')
        self.assertNotEqual(self.upgrade(self.original, dest).returncode, 0)
        self.assertEqual(dest.read_text(), 'keep')
        self.assertNotEqual(self.upgrade(dest, self.root / 'new').returncode, 0)
        self.assertFalse((self.root / 'new').exists())


if __name__ == '__main__':
    unittest.main()
