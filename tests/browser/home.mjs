import { chromium } from '@playwright/test'
import { readFile } from 'node:fs/promises'
import assert from 'node:assert/strict'

const root = 'public/build/'
const manifest = JSON.parse(await readFile(root + 'manifest.json', 'utf8'))
const entry = manifest['resources/js/main.ts']
const data = {
  component: 'Home', url: '/', version: 'test',
  props: {
    userName: 'Camille', accountId: 7, admin: true, csrf: 'test', errors: {},
    dashboards: ['Maison', 'Jardin'].map((name, id) => ({ id, name, widgets_count: 8, scenario_widgets_count: 1 })),
  },
}
const browser = await chromium.launch()
try {
  const page = await browser.newPage()
  const errors = []
  page.on('pageerror', e => errors.push(e.message))
  await page.route('**/*', async route => {
    const path = new URL(route.request().url()).pathname
    if (path.startsWith('/build/assets/')) return route.fulfill({ path: 'public' + path })
    if (path === '/LaraLight/widget/1/import') {
      assert.equal(route.request().method(), 'POST')
      const config = { ...data.props.config, level_min: 7, level_max: 80, dimmer_delay: 6, enable_delay: 1 }
      return route.fulfill({ headers: { 'X-Inertia': 'true' }, json: { ...data, props: { config, errors: {} } } })
    }
    if (path === '/LaraLight/widget/1/sync') {
      assert.equal(route.request().method(), 'POST')
      assert.deepEqual(route.request().postDataJSON() ?? {}, {})
      return route.fulfill({ headers: { 'X-Inertia': 'true' }, json: { ...data, props: { sync: data.props.sync, errors: {} } } })
    }
    if (route.request().headers()['x-inertia-partial-data'] === 'sync') {
      const sync = { ...data.props.sync, dimmer_delay: { desired: 3, reported: null, status: 'timeout', attempts: 3, acknowledged: 1 }, enable_delay: { desired: 1, reported: 1, status: 'synced', acknowledged: 1, attempts: 1 } }
      return route.fulfill({ headers: { 'X-Inertia': 'true' }, json: { ...data, props: { sync } } })
    }
    if (path !== '/') return route.abort()
    await route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<!doctype html>
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <link rel="stylesheet" href="/build/${entry.css[0]}">
      <script type="application/json" data-page="app">${JSON.stringify(data)}</script>
      <div id="app"></div><script type="module" src="/build/${entry.file}"></script>` })
  })
  await page.goto('http://localhost/')
  await page.getByText('Maison', { exact: true }).waitFor({ timeout: 5000 })
  for (const width of [1280, 360]) {
    await page.setViewportSize({ width, height: 800 })
    const header = page.locator('header.site-header')
    const more = header.getByRole('button', { name: 'Plus' })
    const account = header.getByRole('button', { name: 'Camille' })
    assert.equal(await header.getByRole('link', { name: 'Messages' }).getAttribute('href'), '/message')
    await more.click()
    const menu = header.locator('[popover]:popover-open')
    assert(await menu.getByText('Commandes').isVisible())
    assert(await menu.getByText('Utilisateurs').isVisible())
    assert.equal(await menu.getByText('Mon compte').count(), 0)
    const trigger = await more.boundingBox()
    const box = await menu.boundingBox()
    assert(box.y >= trigger.y + trigger.height && box.x >= 0 && box.x + box.width <= width)
    await account.click()
    assert.equal(await menu.count(), 1)
    assert.equal(await menu.getByText('Mon compte').getAttribute('href'), '/user/edit/7')
    assert(await menu.getByRole('button', { name: 'Déconnexion' }).isVisible())
    await page.keyboard.press('Escape')
    assert.equal(await menu.count(), 0)
    await more.focus()
    await page.keyboard.press('Enter')
    await page.keyboard.press('Tab')
    assert(await menu.getByText('Commandes').evaluate(el => el === document.activeElement))
    await page.mouse.click(4, 4)
    assert.equal(await menu.count(), 0)
    await page.getByText('Nouveau tableau').click()
    await page.getByLabel('Nom du tableau').fill('Cuisine')
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
    await page.getByText('Annuler').click()
  }
  data.props.admin = false
  await page.reload()
  await page.getByRole('button', { name: 'Plus' }).click()
  const tools = page.locator('header [popover]:popover-open')
  assert(await tools.getByText('Spotify').isVisible())
  assert.equal(await tools.getByText('Administration').count(), 0)
  assert.equal(await tools.getByText('Plugins').count(), 0)
  await page.keyboard.press('Escape')
  data.component = 'Dashboard'
  data.props = {
    ...data.props, board: { id: 1, name: 'Maison' }, preview: true,
    scenes: [], scenarios: [], sensors: [],
    widgets: [1, 2, 3].map(id => ({
      id, sensorId: id, name: 'Lampe ' + id, kind: 'light', plugin: 'tchoblond59/laralight', component: 'dimmer', state: { mode: 'auto' }, value: 50,
      actions: [{ id: 'level', name: 'Luminosité' }, { id: 'mode', name: 'Mode' }],
      width: 1, height: 1, icon: null, color: null,
    })),
  }
  await page.setViewportSize({ width: 1366, height: 960 })
  await page.reload()
  await page.getByText('Modifier', { exact: true }).click()
  const cells = page.locator('.cell')
  async function drag(selector, dx, dy) {
    const handle = page.locator(selector).first()
    await handle.scrollIntoViewIfNeeded()
    const { x, y, width, height } = await handle.boundingBox()
    await page.mouse.move(x + width / 2, y + height / 2)
    await page.mouse.down()
    await page.mouse.move(x + width / 2 + dx, y + height / 2 + dy, { steps: 10 })
    await page.mouse.up()
  }
  await drag('.tools .handle', 310, 0)
  assert.equal(await cells.first().getAttribute('data-widget'), '2')
  await drag('.resize-grip', 250, 190)
  await page.getByRole('button', { name: 'Personnaliser Lampe 2' }).click()
  await page.getByRole('button', { name: 'Soleil', exact: true }).click()
  await page.getByRole('button', { name: 'Couleur Indigo' }).click()
  await page.getByText('Appliquer', { exact: true }).click()
  assert.equal(await cells.first().locator('.custom-icon').count(), 1)
  assert.deepEqual(await cells.first().evaluate(el => [
    el.style.getPropertyValue('--width'), el.style.getPropertyValue('--height'),
    el.querySelector('article').style.getPropertyValue('--accent'),
  ]), ['2', '2', '#486ad9'])
  await page.setViewportSize({ width: 360, height: 800 })
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
  await page.getByText('Annuler', { exact: true }).click()
  assert.equal(await cells.first().getAttribute('data-widget'), '1')
  const commands = []
  await page.route('**/dashboard/1/widget/*/action', route => {
    const input = route.request().postDataJSON()
    commands.push(input)
    return route.fulfill({ json: { status: 'simulated', effects: [] } })
  })
  // The first interaction after a mobile restore must use the renewed session.
  let resumes = 0
  const resumeRoute = async route => {
    const headers = route.request().headers()
    if (headers['x-inertia'] !== 'true') return route.fallback()
    resumes++
    assert(headers['x-inertia-partial-data'].includes('csrf'))
    await new Promise(resolve => setTimeout(resolve, 300))
    await route.fulfill({ json: { ...data, props: { ...data.props, csrf: 'renewed' } }, headers: { 'X-Inertia': 'true' } })
  }
  await page.route('http://localhost/', resumeRoute)
  await page.evaluate(() => {
    window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }))
    document.dispatchEvent(new Event('visibilitychange'))
  })
  const firstCommand = page.waitForRequest('**/widget/1/action', { timeout: 5000 })
  const brightness = page.getByRole('slider', { name: 'Luminosité Lampe 1' })
  await brightness.press('ArrowRight')
  await page.getByText('Lampe 1 · Commande simulée').waitFor({ timeout: 5000 })
  assert.equal((await firstCommand).headers()['x-csrf-token'], 'renewed')
  assert.equal(resumes, 1)

  assert.deepEqual(commands.pop(), { action: 'level', value: 51 })
  const modeResponse = page.waitForResponse('**/widget/1/action', { timeout: 5000 })
  await page.getByRole('combobox', { name: 'Mode' }).first().selectOption('manual')
  await modeResponse
  assert.deepEqual(commands.pop(), { action: 'mode', mode: 'manual' })
  let rejected = 0
  await page.route('**/dashboard/1/widget/1/action', route => {
    rejected++
    return route.fulfill({ status: 419, json: {} })
  }, { times: 1 })
  const renewed = page.waitForResponse(response => response.headers()['x-inertia'] === 'true', { timeout: 5000 })
  await brightness.press('ArrowRight')
  await renewed
  await page.getByText('Session à actualiser. Commande non envoyée.').waitFor({ timeout: 5000 })
  assert.equal(rejected, 1)
  assert.equal(commands.length, 0)
  assert.equal(resumes, 2)
  // A transient HTTP failure on desktop tab restore must recover without another click.
  await page.route('http://localhost/', route => route.abort('failed'), { times: 1 })
  const retryResponse = page.waitForResponse(response => response.headers()['x-inertia'] === 'true', { timeout: 5000 })
  await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')))
  await page.getByText('Session à vérifier · nouvelle tentative…').waitFor({ timeout: 3000 })
  await retryResponse
  assert.equal(resumes, 3)
  assert.equal(commands.length, 0)
  await page.unroute('http://localhost/', resumeRoute)

  // A failed private-channel subscription must not block a valid HTTP command.
  data.props.reverbKey = 'board-test'
  let subscriptions = 0
  const authRoute = route => {
    subscriptions++
    if (subscriptions === 1) return route.fulfill({ status: 503, json: {} })
    return route.fulfill({ json: { auth: 'board-test:signed' } })
  }
  const boardRoute = route => route.request().headers()['x-inertia'] === 'true'
    ? route.fulfill({ json: data, headers: { 'X-Inertia': 'true' } }) : route.fallback()
  await page.route('http://localhost/', boardRoute)
  await page.route('**/broadcasting/auth', authRoute)
  await page.routeWebSocket('**/app/board-test**', ws => {
    ws.onMessage(raw => {
      const packet = JSON.parse(raw)
      if (packet.event === 'pusher:subscribe') {
        assert.equal(packet.data.channel, 'private-dashboard.1')
        ws.send(JSON.stringify({ event: 'pusher_internal:subscription_succeeded', channel: packet.data.channel, data: '{}' }))
      }
    })
    ws.send(JSON.stringify({ event: 'pusher:connection_established', data: JSON.stringify({ socket_id: '1.2', activity_timeout: 30 }) }))
  })
  await page.reload()
  await page.getByText('Temps réel · reconnexion…').waitFor({ timeout: 5000 })
  await brightness.press('ArrowRight')
  await page.getByText('Lampe 1 · Commande simulée').waitFor({ timeout: 5000 })
  await page.getByText('En direct', { exact: true }).waitFor({ timeout: 5000 })
  assert.equal(subscriptions, 2)
  assert.deepEqual(commands.splice(0), [{ action: 'level', value: 51 }])
  const restoredBoard = page.waitForResponse(response => response.request().headers()['x-inertia-partial-data']?.includes('csrf'), { timeout: 5000 })
  await page.evaluate(() => {
    Object.defineProperty(document, 'hidden', { value: true, configurable: true })
    document.dispatchEvent(new Event('visibilitychange'))
    delete document.hidden
    document.dispatchEvent(new Event('visibilitychange'))
  })
  await restoredBoard
  await page.getByText('En direct', { exact: true }).waitFor({ timeout: 5000 })
  assert.equal(subscriptions, 2)
  await page.unroute('**/broadcasting/auth', authRoute)
  await page.unroute('http://localhost/', boardRoute)
  delete data.props.reverbKey
  data.props.widgets = [{ ...data.props.widgets[0], kind: 'shutter', plugin: 'tchoblond59/ssrollershutter', component: 'shutter', name: 'Salon',
    actions: [{ id: 'stop', name: 'Arrêter' }, { id: 'position', name: 'Fermeture' }] }]
  await page.reload()
  assert(await page.getByRole('button', { name: 'Ouvrir Salon' }).isDisabled())
  await page.getByRole('button', { name: 'Stop Salon' }).click()
  await page.getByText('Salon · Commande simulée').waitFor({ timeout: 5000 })
  assert.deepEqual(commands.pop(), { action: 'stop' })
  await page.getByRole('slider', { name: 'Fermeture Salon' }).press('End')
  await page.getByText('Salon · Commande simulée').waitFor({ timeout: 5000 })
  assert.deepEqual(commands.pop(), { action: 'position', value: 100 })
  data.props.widgets = [
    { ...data.props.widgets[0], name: 'Prise', plugin: 'tchoblond59/ssrelay', component: 'switch', kind: 'relay', label: 'Relais', value: 0, actions: [{ id: 'on', name: 'Allumer' }] },
  ]
  let command
  await page.route('**/dashboard/1/widget/1/action', route => {
    command = route.request().postDataJSON()
    return route.fulfill({ json: { status: 'simulated', effects: [{ kind: 'relay', sensor: 1, value: 1 }] } })
  })
  await page.reload()
  const relay = page.getByRole('switch', { name: 'Prise' })
  await relay.click()
  await page.getByText('Allumé', { exact: true }).waitFor()
  assert.deepEqual(command, { action: 'on' })
  assert.equal(await relay.getAttribute('aria-checked'), 'true')
  assert(await relay.isDisabled())
  data.props.widgets = [
    { ...data.props.widgets[0], name: 'Sonde', kind: 'temperature', label: 'Température', plugin: 'tchoblond59/sstemp', component: 'thermometer', value: -2.5, state: { humidity: 0 }, actions: [] },
    { ...data.props.widgets[0], id: 2, sensorId: 2, name: 'Entrée', kind: 'motion', label: 'Présence', plugin: 'tchoblond59/ssmotionsensor', component: 'presence', value: 0, actions: [] },
  ]
  await page.reload()
  for (const text of ['-2,5 °C', 'Humidité 0 %', 'Aucune']) {
    await page.getByText(text, { exact: true }).waitFor({ timeout: 5000 })
  }
  assert.equal(await page.getByRole('switch').count(), 0)
  assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
  data.props.widgets[1].value = null
  await page.reload()
  await page.getByText('Inconnue', { exact: true }).waitFor({ timeout: 5000 })
  data.props.widgets = [
    { ...data.props.widgets[0], kind: 'meter', plugin: 'tchoblond59/sscompteur', component: 'energy', label: 'Énergie du mois', value: 3.5 },
    { ...data.props.widgets[1], kind: 'counter', plugin: 'tchoblond59/compteurcycle', component: 'cycles', label: 'Compteur de cycles', value: 42, description: 'Ouverte' },
  ]
  await page.reload()
  await page.getByText('3,5 kWh', { exact: true }).waitFor({ timeout: 5000 })
  await page.getByText('Ouverte', { exact: true }).waitFor({ timeout: 5000 })
  data.props.widgets[0].plugin = 'example/uninstalled'
  await page.reload()
  await page.getByText('Widget indisponible', { exact: true }).waitFor({ timeout: 5000 })
  await page.getByText('Ouverte', { exact: true }).waitFor({ timeout: 5000 })
  const diagnostic = {
    address: '0x3E', code: null, errors: 49, detail: 'Aucune erreur I²C récente',
    seen: new Date().toISOString(), lastError: null, timeout: 180,
  }
  data.props.widgets = [{ ...data.props.widgets[0], kind: 'ultilight', name: 'Module 1',
    plugin: 'tchoblond59/laralight', component: 'ultilight', state: diagnostic, actions: [], value: 49 }]
  await page.reload()
  await page.getByText('Aucune erreur I²C récente', { exact: true }).waitFor({ timeout: 5000 })
  assert(await page.getByText('I²C 0x3E · 49 erreurs').isVisible())
  diagnostic.seen = new Date(Date.now() - 181000).toISOString()
  await page.reload()
  await page.getByText('Silence depuis 3 min ou plus').waitFor({ timeout: 5000 })
  data.component = 'tchoblond59/laralight::Diagnostic'
  data.props = { errors: {}, userName: 'Camille', csrf: 'test', preview: true,
    widget: { id: 2, name: 'Module 1', dashboard_id: 1, sensor_id: 7 }, diagnostic,
    history: { data: [{ id: 1, date: diagnostic.seen, value: 'ERR c=2 e=49', detail: 'Adresse I²C sans réponse' }] } }
  await page.reload()
  await page.getByText('ERR c=2 e=49', { exact: true }).waitFor({ timeout: 5000 })
  assert(await page.getByText('Adresse I²C sans réponse').isVisible())
  Object.assign(diagnostic, {
    seen: new Date().toISOString(), code: 2, incidents: 1, recoveries: 2, sharedFault: true,
    detail: 'Adresse I²C sans réponse', uptime: 3600, ackAge: 15, reset: 'Sous-tension',
    targets: '75 / — / — / —', applied: '50 / — / — / —',
  })
  data.props.ackMinutes = 1438
  await page.reload()
  await page.getByText('Défaut simultané des deux variateurs').waitFor({ timeout: 5000 })
  for (const label of ['Sous-tension', diagnostic.targets, diagnostic.applied, '1438 / 1 440']) {
    assert(await page.getByText(label, { exact: true }).isVisible())
  }
  data.component = 'tchoblond59/compteurcycle::Settings'
  data.props = { errors: {}, userName: 'Camille', csrf: 'test', widget: { id: 2, name: 'Porte', dashboard_id: 1 },
    kind: 'counter', preview: true, config: null }
  await page.reload()
  await page.getByRole('button', { name: 'Créer la configuration' }).waitFor({ timeout: 5000 })
  data.props.config = { id: 7, nb_cycles: 42 }
  data.props.controls = [{ id: 'stop', name: 'Arrêter' }]
  await page.reload()
  assert(await page.getByRole('button', { name: 'Arrêter' }).isDisabled())
  assert.equal(await page.getByRole('button', { name: 'Démarrer' }).count(), 0)
  for (const [component, props] of [
    ['Auth', { mode: 'login', userName: null }],
    ['Management', { section: 'user', action: 'create' }],
    ['Automation', { section: 'scenario', scenarios: [{ id: 1, name: 'Matin' }] }],
    ['Messages', { messages: { data: [], current_page: 1 }, filters: {}, tab_commands: [], tab_types: [] }],
    ['Plugins', { plugins: [] }],
    ['Spotify', { preview: true }],
    ...['ssrelay', 'sscompteur', 'sstemp', 'ssmotionsensor', 'ssrollershutter'].map(name => [
      'tchoblond59/' + name + '::Settings',
      { widget: { id: 1, name: 'Test', dashboard_id: 1, sensor_id: 3 }, history: [], preview: true },
    ]),
    ['tchoblond59/laralight::Settings', { widget: { id: 1, name: 'Cuisine', dashboard_id: 1 }, kind: 'light', periods: [], detectors: [31],
      sync: {
        level_min: { desired: 12, reported: 12, status: 'synced', acknowledged: 1, attempts: 1 },
        level_max: { desired: 100, reported: 85, status: 'mismatch', acknowledged: 1, attempts: 2 },
        dimmer_delay: { desired: 3, reported: null, status: 'timeout', attempts: 3 },
        enable_delay: { desired: 1, reported: null, status: 'pending', attempts: 1 },
      },
      config: { mode: 'auto', delay: 5, level_min: 12, lux_limit: 80, enable_delay: 1 },
      sensors: [{ id: 31, name: 'PIR' }, { id: 32, name: 'Radar' },
        ...Array.from({ length: 5 }, (_, id) => ({ id, name: 'Capteur ' + id }))] }],
    ['Error', { code: 404 }],
  ]) {
    data.component = component
    data.props = { errors: {}, userName: 'Camille', csrf: 'test', ...props }
    await page.reload()
    await page.locator('main h1').waitFor({ timeout: 4000 })
    if (component === 'tchoblond59/laralight::Settings') {
      const field = page.locator('fieldset')
      assert(await field.getByLabel('PIR').isChecked())
      await field.getByRole('searchbox').fill('rad')
      await field.getByLabel('Radar').check()
      assert(await field.getByLabel('PIR').isHidden())
      assert(await page.getByRole('radio', { name: /Automatique/ }).isChecked())
      await page.locator('[name=lux_sensor]').selectOption('31')
      await page.locator('input[type=number][name=lux_limit]').fill('')
      await page.locator('input[type=number][name=delay]').fill('7')
      await page.getByRole('radio', { name: /Horaire/ }).check()
      assert(await page.locator('input[type=number][name=lux_limit]').isHidden())
      assert(await page.locator('[name=lux_sensor]').isHidden())
      assert(await page.locator('input[type=number][name=delay]').isVisible())
      assert(await field.isVisible())
      await page.getByRole('radio', { name: /Manuel/ }).check()
      for (const selector of ['fieldset', 'input[type=number][name=delay]', 'input[type=number][name=lux_limit]', '[name=from]']) {
        assert(await page.locator(selector).isHidden(), selector)
      }
      assert(await page.locator('[name=enable_delay]').isVisible())
      for (const status of ['Synchronisé', 'Valeur différente', 'Sans confirmation', 'En attente']) {
        assert(await page.locator('.feedback ul').getByText(status).isVisible())
      }
      await page.locator('[name=level_max]').fill('8')
      assert(await page.getByRole('button', { name: 'Enregistrer l’éclairage' }).isDisabled())
      await page.getByRole('button', { name: 'Forcer la synchronisation' }).click()
      await page.getByText('Synchronisation relancée.').waitFor({ timeout: 3000 })
      assert.equal(await page.locator('[name=level_max]').inputValue(), '8')
      await page.locator('[name=level_max]').fill('100')
      await page.locator('[name=dimmer_delay]').fill('256')
      assert(await page.locator('[name=dimmer_delay]').evaluate(el => el.validity.rangeOverflow))
      await page.locator('[name=enable_delay]').uncheck()
      await page.locator('[name=dimmer_delay]').fill('255')
      await page.locator('.reading').filter({ hasText: 'Fondu progressif' }).getByText('Synchronisé').waitFor({ timeout: 8000 })
      assert(await page.locator('.feedback ul').getByText('Réception confirmée').isVisible())
      assert.equal(await page.locator('[name=dimmer_delay]').inputValue(), '255')
      assert(await page.getByRole('radio', { name: /Manuel/ }).isChecked())
      await page.getByRole('radio', { name: /Horaire/ }).check()
      assert(await field.evaluate(el => el.closest('form').checkValidity()))
      const values = await field.evaluate(el => Object.fromEntries(new FormData(el.closest('form'))))
      assert.equal(values.mode, 'time')
      assert.equal(values.level_min, '12')
      assert.equal(values.lux_limit, '80')
      assert.equal(values.delay, '7')
      assert.equal(values.lux_sensor, '31')
      assert.equal(values.enable_delay, undefined)
      await page.getByRole('button', { name: 'Récupérer depuis le module' }).click()
      await page.getByText('Réglages du module appliqués dans LaraHome.').waitFor({ timeout: 3000 })
      assert.equal(await page.locator('[name=level_min]').inputValue(), '7')
      assert.equal(await page.locator('[name=level_max]').inputValue(), '80')
      assert.equal(await page.locator('[name=dimmer_delay]').inputValue(), '6')
      assert(await page.locator('[name=enable_delay]').isChecked())
      assert(await page.getByRole('radio', { name: /Horaire/ }).isChecked())
      assert.equal(await page.locator('input[type=number][name=delay]').inputValue(), '7')
      await page.getByText('Créer une commande', { exact: true }).click()
      await page.locator('select[name=type]').selectOption('SWITCH_OFF_ALL')
      assert.equal(await page.locator('input[name=value]').count(), 0)
      assert.deepEqual(await field.evaluate(el => new FormData(el.closest('form')).getAll('detectors[]')), ['31', '32'])
    }
    assert(await page.evaluate(() => !window.jQuery && document.documentElement.scrollWidth <= innerWidth), component)
  }
  page.setDefaultTimeout(4000)
  for (const [section, list] of [['scenario', 'scenarios'], ['command', 'commands'], ['plugin', 'plugins']]) {
    const item = { id: 8, name: 'Cuisine', enable: false, installed: true, supported: true }
    data.component = section === 'plugin' ? 'Plugins' : 'Automation'
    data.props = { errors: {}, userName: 'Camille', csrf: 'test', section, [list]: [item] }
    await page.reload()
    const control = page.getByRole('switch', { name: 'Activation · Cuisine' })
    await control.waitFor()
    for (const enabled of [true, false]) {
      const url = section === 'plugin' ? '/plugins/' + (enabled ? 'enable' : 'disable') : '/' + section + '/enable/8'
      let submitted
      await page.route('**' + url, async route => {
        submitted = route.request().postDataJSON()
        item.enable = enabled
        await route.fulfill({ json: data, headers: { 'X-Inertia': 'true' } })
      }, { times: 1 })
      if (enabled) await control.click()
      else await control.press('Space')
      await page.waitForSelector('input[role=switch]:enabled' + (enabled ? ':checked' : ':not(:checked)'))
      assert.deepEqual(submitted, section === 'plugin' ? { plugin: 8 } : enabled ? { ['enable_' + section]: 1 } : {})
    }
  }
  data.component = 'Management'
  const counts = { dashboards: 2, widgets: 3, scenario_widgets: 1, alerts: 0 }
  const account = { id: 2, name: 'Lou', email: 'lou@example.org', is_active: true, ...counts }
  data.props = { errors: {}, userName: 'Camille', accountId: 1, admin: true, section: 'user', action: 'index',
    users: [{ id: 1, name: 'Camille', is_active: true }, account] }
  await page.reload()
  const toggleAccount = page.getByRole('switch')
  await toggleAccount.waitFor()
  assert.equal(await toggleAccount.count(), 1)
  await page.route('**/user/status/2', async route => {
    assert.deepEqual(route.request().postDataJSON(), { active: 0 })
    account.is_active = false
    await route.fulfill({ json: data, headers: { 'X-Inertia': 'true' } })
  })
  await toggleAccount.click()
  await page.getByText('Désactivé', { exact: true }).waitFor()
  const removeAccount = page.getByRole('button', { name: 'Supprimer définitivement' })
  await removeAccount.click()
  const modal = page.getByRole('dialog')
  assert.match(await modal.innerText(), /Widgets de capteurs · 3/)
  await page.keyboard.press('Escape')
  await removeAccount.click()
  const confirmAccount = modal.getByRole('button', { name: 'Supprimer définitivement' })
  await modal.getByRole('textbox').fill('incorrect')
  assert.ok(await confirmAccount.isDisabled())
  await modal.getByRole('textbox').fill(account.email)
  await page.route('**/user/delete/2', async route => {
    assert.deepEqual(route.request().postDataJSON(), { confirmation: account.email, counts })
    data.props.users.pop()
    await route.fulfill({ json: data, headers: { 'X-Inertia': 'true' } })
  })
  await confirmAccount.click()
  await modal.waitFor({ state: 'hidden' })
  assert.equal(await toggleAccount.count(), 0)
  // Drive the real Echo client with a simulated Reverb connection.
  data.component = 'Messages'
  data.props = {
    userName: 'Camille', csrf: 'test', errors: {}, reverbKey: 'example',
    messages: { data: [], current_page: 1, per_page: 2 },
    filters: { command: '0', type: '0', sensor: '3' }, tab_commands: [], tab_types: [],
    source: { node_address: 1, sensor_address: 2 }, sensors: [{ id: 3, name: 'Test' }],
    dateRange: ['2026-01-01T00:00:00Z', '2026-01-02T00:00:00Z'],
  }
  let socket
  let reloads = 0
  await page.route('**/broadcasting/auth', route => route.fulfill({ json: { auth: 'example:signed' } }))
  await page.route('http://localhost/', route => {
    if (!route.request().headers()['x-inertia']) return route.fallback()
    reloads++
    return route.fulfill({ json: data, headers: { 'X-Inertia': 'true' } })
  })
  await page.routeWebSocket('**/app/example**', ws => {
    socket = ws
    ws.onMessage(raw => {
      const packet = JSON.parse(raw)
      if (packet.event === 'pusher:subscribe') {
        assert.equal(packet.data.channel, 'private-messages')
        ws.send(JSON.stringify({ event: 'pusher_internal:subscription_succeeded', channel: packet.data.channel, data: '{}' }))
      }
    })
    ws.send(JSON.stringify({ event: 'pusher:connection_established', data: JSON.stringify({ socket_id: '1.2', activity_timeout: 30 }) }))
  })
  await page.reload()
  await page.getByText('En direct', { exact: true }).waitFor({ timeout: 5000 })
  const push = (id, fields = {}) => socket.send(JSON.stringify({
    event: 'message.received', channel: 'private-messages',
    data: JSON.stringify({ id, node_address: 1, sensor_address: 2, command: 0, type: 0,
      ack: 0, value: 'trame-' + id, created_at: '2026-01-01T12:00:00Z', ...fields }),
  }))
  push(10, { type: 1 })
  push(11, { command: 1 })
  push(12, { sensor_address: 3 })
  push(13, { created_at: '2026-01-03T00:00:00Z' })
  push(1)
  push(1)
  push(2)
  push(3, { description: { sensor: 'Salon', severity: 2, ambiguous: true, matches: [
    { id: 'test/a', plugin: 'Module A', title: 'Éclairage allumé', icon: 'lightbulb', priority: 300, severity: 0 },
    { id: 'test/b', plugin: 'Module B', title: 'Défaut signalé', icon: 'info', priority: 300, severity: 2 },
  ] } })
  await page.getByText('trame-3').waitFor({ timeout: 4000 })
  assert.deepEqual(await page.locator('tbody td:last-child').allTextContents(), ['trame-3', 'trame-2'])
  const frame = page.locator('tbody tr').first()
  assert(await frame.getByText('Erreur', { exact: true }).isVisible())
  assert(await frame.getByText('Éclairage allumé', { exact: true }).isVisible())
  await frame.locator('summary').click()
  assert(await frame.getByText('Plusieurs interprétations ont la même priorité.').isVisible())
  assert(await frame.getByText(/Défaut signalé/).isVisible())
  assert.equal(reloads, 1)
  data.props.messages.data = [{ id: 4, created_at: '2026-01-01T12:01:00Z', value: 'rattrapage' }]
  await socket.close()
  await page.getByText('rattrapage').waitFor({ timeout: 8000 })
  assert.equal(reloads, 2)
  assert.deepEqual(errors, [])
} finally {
  await browser.close()
}
