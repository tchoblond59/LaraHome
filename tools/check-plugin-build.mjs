import { existsSync, readFileSync } from 'node:fs'
import { relative, resolve, sep } from 'node:path'

const read = file => JSON.parse(readFileSync(file, 'utf8'))
const assets = read('public/build/manifest.json')
const packages = read('vendor/composer/installed.json').packages
let count = 0
for (const pkg of packages) {
  if (!pkg['install-path']) continue
  const root = resolve('vendor/composer', pkg['install-path'])
  const manifest = read(resolve(root, 'composer.json'))
  if (!manifest.extra?.larahome?.frontend) continue
  const prefix = relative('.', root).split(sep).join('/') + '/resources/js/'
  const entries = Object.entries(assets).filter(([path]) => path.startsWith(prefix))
  if (!entries.length || entries.some(([, asset]) => !existsSync('public/build/' + asset.file))) {
    throw new Error('Missing plugin assets: ' + pkg.name)
  }
  count++
  console.log(pkg.name, entries.length, 'frontend chunks')
}
if (count === 0) throw new Error('No LaraHome plugin frontends installed')
