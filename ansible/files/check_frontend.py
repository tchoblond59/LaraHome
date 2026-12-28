"""Validate the extracted Vite release before entering maintenance."""
import json
from pathlib import Path

build = Path('public/build').resolve()
manifest = json.loads((build / 'manifest.json').read_text())
if 'resources/js/main.ts' not in manifest:
    raise SystemExit('Missing LaraHome entry point')
for key, chunk in manifest.items():
    for name in [chunk['file'], *chunk.get('css', []), *chunk.get('assets', [])]:
        path = (build / name).resolve()
        if build not in path.parents or not path.is_file() or not path.stat().st_size:
            raise SystemExit(f'Missing or invalid asset for {key}')
    for dependency in chunk.get('imports', []) + chunk.get('dynamicImports', []):
        if dependency not in manifest:
            raise SystemExit(f'Missing import for {key}')
for package in json.loads(Path('vendor/composer/installed.json').read_text())['packages']:
    if package.get('extra', {}).get('larahome', {}).get('frontend'):
        prefix = 'vendor/' + package['name'] + '/resources/js/'
        if not any(key.startswith(prefix) for key in manifest):
            raise SystemExit('Missing frontend for ' + package['name'])
