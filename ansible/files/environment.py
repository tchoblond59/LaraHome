"""Create a separate production environment without exporting secrets to Ansible."""
import os
import re
import secrets
import sys
from pathlib import Path

source, destination, domain, port = sys.argv[1:]
lines = Path(source).read_text().splitlines()
values = {}
for line in lines:
    match = re.match(r'^\s*(?:export\s+)?([A-Za-z_]\w*)\s*=(.*)$', line)
    if match:
        values[match[1]] = match[2].strip()
for key in ('APP_KEY', 'DB_DATABASE', 'DB_USERNAME'):
    if not values.get(key, '').strip("'\""):
        raise SystemExit('Missing production variable: ' + key)
updates = {
    'BROADCAST_DRIVER': '"null"', 'MQTT_INCOMING_TOPIC': values.get('MQTT_INCOMING_TOPIC') or 'mysensors-out',
    'APP_ENV': 'production', 'APP_DEBUG': 'false', 'APP_URL': 'https://' + domain,
    'LARAHOME_PREVIEW': 'false', 'SESSION_SECURE_COOKIE': 'true',
    'DASHBOARD_REALTIME': 'true', 'REVERB_HOST': '127.0.0.1',
    'REVERB_PORT': port, 'REVERB_SCHEME': 'http', 'REVERB_ALLOWED_ORIGINS': domain,
    'REVERB_APP_ID': values.get('REVERB_APP_ID') or 'larahome',
    'REVERB_APP_KEY': values.get('REVERB_APP_KEY') or secrets.token_hex(16),
    'REVERB_APP_SECRET': values.get('REVERB_APP_SECRET') or secrets.token_hex(32),
}
if values.get('MQTT_USERNAME') or values.get('MQTT_USER'):
    updates['MQTT_USERNAME'] = values.get('MQTT_USERNAME') or values['MQTT_USER']
pattern = re.compile(r'^\s*(?:export\s+)?(' + '|'.join([*updates, 'EVENT_API_ID', 'EVENT_API_KEY']) + r')\s*=')
output = [line for line in lines if not pattern.match(line)]
output.extend(key + '=' + value for key, value in updates.items())
os.umask(0o077)
with open(destination, 'x') as stream:
    stream.write('\n'.join(output) + '\n')
