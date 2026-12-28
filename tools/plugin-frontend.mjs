import { readFileSync, writeFileSync, realpathSync } from 'node:fs'
import { dirname, relative, resolve, sep } from 'node:path'

const read = file => JSON.parse(readFileSync(file, 'utf8'))
const installed = read('vendor/composer/installed.json').packages
const imports = ["import type { Plugin } from './sdk'"]
const entries = []
const sources = []
for (const pkg of installed) {
  if (!pkg['install-path']) continue
  const root = resolve('vendor/composer', pkg['install-path'])
  const manifest = read(resolve(root, 'composer.json'))
  const entry = manifest.extra?.larahome?.frontend
  if (entry === undefined) continue
  if (manifest.name !== pkg.name || !/^resources\/js\/[\w./-]+\.ts$/.test(entry) || entry.includes('..')) {
    throw new Error('Invalid frontend manifest: ' + pkg.name)
  }
  const file = resolve(root, entry)
  if (!realpathSync(file).startsWith(realpathSync(root) + sep)) throw new Error('Invalid path: ' + file)
  const id = 'plugin' + entries.length
  const spec = relative('resources/js', file).split(sep).join('/').slice(0, -3)
  imports.push('import ' + id + ' from ' + JSON.stringify(spec))
  entries.push('  [' + JSON.stringify(pkg.name) + ', ' + id + '],')
  sources.push('@source "' + relative('resources/css', dirname(file)).split(sep).join('/') + '";')
}
writeFileSync('resources/js/plugins.generated.ts', [...imports, 'const plugins: [string, Plugin][] = [', ...entries, ']', 'export default plugins', ''].join('\n'))
writeFileSync('resources/css/plugins.generated.css', sources.join('\n') + '\n')
console.log('LaraHome frontends:', entries.length)
