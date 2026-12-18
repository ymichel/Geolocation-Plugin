// Checks the period of the block "Geolocation Map": which posts the maps show for every choice, also from the cache,
// the controls in the editor with the preview, and that pre-caching only covers the posts of the period.
// Creates or updates the page "Period test". Moves the dates of four demo posts and restores them at the end.
const { chromium } = require('playwright-core');
const { base, report } = require('./lib');

(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1366, height: 950 } })).newPage();
  const errors = [];
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  const out = {};
  await page.goto(base + '/', { waitUntil: 'load' });
  const admin = () => page.goto(base + '/wp-admin/edit.php?post_type=page', { waitUntil: 'load' });
  await admin();

  // The day of the website, whatever the time zone of this computer is.
  const today = await page.evaluate(() => wp.date.date('Y-m-d'));
  const year = Number(today.slice(0, 4));
  const daysAgo = n => new Date(Date.parse(today + 'T12:00:00Z') - n * 86400000).toISOString().slice(0, 10);
  out.today = today;

  const getPosts = () => page.evaluate(async () => (await wp.apiFetch({ path: '/wp/v2/posts?per_page=100&context=edit&status=publish' })).map(p => ({ id: p.id, title: p.title.raw, date: p.date })));
  const setDates = list => page.evaluate(async l => { for (const p of l) await wp.apiFetch({ path: '/wp/v2/posts/' + p.id, method: 'POST', data: { date: p.date } }); }, list);
  const savePage = blocks => page.evaluate(async content => {
    const found = (await wp.apiFetch({ path: '/wp/v2/pages?per_page=100&context=edit' })).find(p => p.title.raw === 'Period test');
    const p = await wp.apiFetch({ path: '/wp/v2/pages' + (found ? '/' + found.id : ''), method: 'POST', data: { title: 'Period test', content, status: 'publish' } });
    return { id: p.id, link: p.link };
  }, blocks.map(b => '<!-- wp:geolocation/map ' + JSON.stringify(b) + ' /-->').join('\n\n'));
  const markers = () => page.evaluate(() => [...document.querySelectorAll('.geolocation-page-map')].map(m => JSON.parse(m.dataset.markers)));
  const tiles = async id => {
    await page.goto(base + '/wp-admin/admin-ajax.php?action=geolocation_test&do=tiles&post=' + id, { waitUntil: 'load' });
    const count = JSON.parse(await page.locator('body').innerText()).data.tiles.length;
    await admin();
    return count;
  };

  // The posts which are on a map without a period, for a logged in visitor.
  let info = await savePage([{}]);
  await page.goto(info.link, { waitUntil: 'load' });
  const all = (await markers())[0];
  out.markerKeys = Object.keys(all[0] || {});
  const key = ['title', 'name'].find(k => all[0] && k in all[0]);
  await admin();
  const before = (await getPosts()).filter(p => all.some(m => m[key] === p.title));
  const moved = before.slice(0, 4);
  // The first and last moments of the years and of today: both limits of a period belong to it.
  const dates = [(year - 1) + '-12-31T23:59:30', year + '-01-01T00:00:00', today + 'T00:00:00', daysAgo(7) + 'T12:00:00'];

  const PERIODS = [
    ['all', {}, () => true],
    ['this year', { period: 'this_year' }, d => d.slice(0, 4) === String(year)],
    ['last year', { period: 'last_year' }, d => d.slice(0, 4) === String(year - 1)],
    ['today', { period: 'last_days', days: 1 }, d => d === today],
    ['7 days', { period: 'last_days', days: 7 }, d => d >= daysAgo(6) && d <= today],
    ['8 days', { period: 'last_days', days: 8 }, d => d >= daysAgo(7) && d <= today],
    ['two days', { period: 'fixed', dateFrom: (year - 1) + '-12-31', dateTo: year + '-01-01' }, d => d >= (year - 1) + '-12-31' && d <= year + '-01-01'],
    ['only from', { period: 'fixed', dateFrom: year + '-01-01' }, d => d >= year + '-01-01'],
    ['only to', { period: 'fixed', dateTo: (year - 1) + '-12-31' }, d => d <= (year - 1) + '-12-31'],
    ['reversed', { period: 'fixed', dateFrom: '2001-01-02', dateTo: '2001-01-01' }, () => false],
  ];
  const expected = {};
  try {
    await setDates(moved.map((p, i) => ({ id: p.id, date: dates[i] })));
    const posts = (await getPosts()).filter(p => before.some(b => b.id === p.id));
    const wanted = PERIODS.map(([, , test]) => posts.filter(p => test(p.date.slice(0, 10))).map(p => p.title).sort());
    info = await savePage(PERIODS.map(([, atts]) => atts));
    for (const run of ['first view', 'second view, from the cache']) {
      await page.goto(info.link, { waitUntil: 'load' });
      const shown = (await markers()).map(list => list.map(m => m[key]).sort());
      out[run] = {};
      PERIODS.forEach(([name], i) => {
        // A block without a matching post shows nothing at all or an empty map.
        out[run][name] = (shown[i] || []).length + ' of ' + wanted[i].length;
        expected[run + ': ' + name] = JSON.stringify(shown[i] || []) === JSON.stringify(wanted[i]);
      });
    }
    await admin();

    // Pre-caching: no post, no tiles; one post, fewer tiles than for all of them or as many for a single view.
    out.tiles = {};
    for (const [name, atts] of [['none', { period: 'fixed', dateTo: '1990-01-01' }], ['today', { period: 'last_days', days: 1 }]]) {
      out.tiles[name] = await tiles((await savePage([atts])).id);
    }
    expected['no tiles to pre-cache without a matching post'] = out.tiles.none === 0;
    expected['tiles to pre-cache for a post of today'] = out.tiles.today > 0;

    // Editor: choose the periods in the sidebar; the preview follows.
    info = await savePage([{}]);
    await page.goto(base + '/wp-admin/post.php?post=' + info.id + '&action=edit', { waitUntil: 'load' });
    await page.waitForSelector('.editor-visual-editor, .edit-post-visual-editor', { timeout: 30000 });
    await page.waitForTimeout(4000);
    if (await page.$('.components-modal__frame')) { await page.keyboard.press('Escape'); await page.waitForTimeout(500); }
    await page.evaluate(async () => {
      const block = wp.data.select('core/block-editor').getBlocks().find(b => b.name === 'geolocation/map');
      await wp.data.dispatch('core/block-editor').selectBlock(block.clientId);
      await wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
    });
    const sidebar = page.locator('.block-editor-block-inspector');
    const select = sidebar.getByLabel('Period', { exact: true });
    const attributes = () => page.evaluate(() => wp.data.select('core/block-editor').getSelectedBlock().attributes);
    const controls = async () => [await sidebar.locator('input[type=date]').count(), await sidebar.getByLabel('Number of days').count()].join('/');
    await select.waitFor({ timeout: 30000 });
    out.options = await select.locator('option').allInnerTexts();
    out.controls = { all: await controls() };
    await select.selectOption('last_days');
    out.controls.days = await controls();
    await sidebar.getByLabel('Number of days').fill('7');
    await page.screenshot({ path: 'out/block-period-days.png' });
    out.days = (await attributes()).days;
    await select.selectOption('fixed');
    out.controls.fixed = await controls();
    await sidebar.getByLabel('From', { exact: true }).fill((year - 1) + '-12-31');
    await sidebar.getByLabel('To', { exact: true }).fill((year - 1) + '-12-31');
    await page.waitForTimeout(6000);
    const chosen = await attributes();
    out.chosen = [chosen.period, chosen.dateFrom, chosen.dateTo];
    const day = (year - 1) + '-12-31';
    const ofDay = posts.filter(p => p.date.slice(0, 10) === day).length;
    out.preview = [];
    for (const frame of page.frames().filter(f => f.url().includes('geolocation_preview'))) {
      out.preview.push(await frame.evaluate(() => { const m = document.querySelector('.geolocation-page-map'); return m ? JSON.parse(m.dataset.markers).length : 0; }));
    }
    await select.scrollIntoViewIfNeeded();
    await page.screenshot({ path: 'out/block-period-fixed.png' });
    expected['five choices in the editor'] = out.options.length === 5;
    expected['the fields belong to the chosen period'] = out.controls.all === '0/0' && out.controls.days === '0/1' && out.controls.fixed === '2/0';
    expected['the fields set the attributes'] = out.days === 7 && out.chosen.join() === ['fixed', day, day].join();
    expected['the preview shows the posts of the period'] = out.preview.length === 1 && out.preview[0] === ofDay && ofDay > 0;
  } finally {
    await admin();
    await setDates(moved);
  }
  const after = await getPosts();
  expected['four posts moved and restored'] = moved.length === 4 && moved.every(p => after.some(a => a.id === p.id && a.date === p.date));
  out.errors = errors;
  report(out, expected);
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
