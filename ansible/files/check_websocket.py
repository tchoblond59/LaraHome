"""Verify the public WSS handshake through local Nginx, without sending an action."""
import base64
import os
import socket
import ssl
import sys
from pathlib import Path
from urllib.parse import quote

domain = sys.argv[1]
key = next(line.split('=', 1)[1].strip().strip('"').strip("'")
           for line in Path('.env').read_text().splitlines() if line.startswith('REVERB_APP_KEY='))
nonce = base64.b64encode(os.urandom(16)).decode('ascii')
request = (
    f'GET /app/{quote(key, safe="")}?protocol=7&client=js&version=8.6.0 HTTP/1.1\r\n'
    f'Host: {domain}\r\nOrigin: https://{domain}\r\n'
    'Upgrade: websocket\r\nConnection: Upgrade\r\n'
    f'Sec-WebSocket-Key: {nonce}\r\nSec-WebSocket-Version: 13\r\n\r\n'
)
context = ssl.create_default_context()
with socket.create_connection(('127.0.0.1', 443), timeout=8) as tcp:
    with context.wrap_socket(tcp, server_hostname=domain) as ws:
        ws.sendall(request.encode('ascii'))
        status = ws.makefile('rb').readline(256)
        if not status.startswith(b'HTTP/1.1 101 '):
            raise SystemExit('Reverb did not upgrade the HTTPS connection')
