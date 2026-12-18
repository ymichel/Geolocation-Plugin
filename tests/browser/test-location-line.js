// Checks the line with the location ("Posted from …"): the setting on the website, the choices of the block
// "Post Location" in its preview, and its fields in the editor. Restores the default setting at the end.
const { chromium } = require('playwright-core');
const { base, id, report } = require('./lib');

(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1366, height: 950 } })).newPage();
  const errors = [];
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  const out = {};
  const expected = {};
  const post = id('trip-to-potsdam');
  await page.goto(base + '/', { waitUntil: 'load' });

  const editor = async () => {
    await page.goto(base + '/wp-admin/post.php?post=' + post + '&action=edit', { waitUntil: 'load' });
    await page.waitForFunction(() => window.geolocationBlock && window.geolocationBlock.preview, null, { timeout: 30000 });
  };
  await editor();
  const preview = await page.evaluate(() => window.geolocationBlock.preview);
  const link = await page.evaluate(async id => (await wp.apiFetch({ path: '/wp/v2/posts/' + id })).link, post);

  // The line and whether a map is shown, as the website or the preview of the block shows them.
  const read = () => page.evaluate(() => {
    const line = document.querySelector('.geolocation-plain, a.geolocation-link, div.geolocation-link');
    return { line: line ? line.textContent.trim() : null, map: !!document.querySelector('.geolocation-map[data-geolocation]') };
  });
  const block = async atts => {
    await page.goto(preview + '&block=location&post=' + post + '&atts=' + encodeURIComponent(JSON.stringify(atts)), { waitUntil: 'load' });
    return read();
  };
  const setting = async (line, text) => {
    await page.goto(base + '/wp-admin/options-general.php?page=geolocation.php', { waitUntil: 'load' });
    await page.check('#geolocation_location_line_' + line);
    await page.fill('#geolocation_location_text', text);
    await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#settings input[type=submit]')]);
    return page.evaluate(() => [document.querySelector('input[name=geolocation_location_line]:checked').value, document.getElementById('geolocation_location_text').value]);
  };

  try {
    // The default, as before this setting existed.
    out.default = await block({ display: 'map' });
    const place = out.default.line.replace(/^Posted from /, '').replace(/:$/, '');
    out.place = place;
    expected['the default line above a map'] = /^Posted from .+:$/.test(out.default.line) && out.default.map;
    out.plainDefault = await block({ display: 'plain' });
    expected['the default line as text ends with a full stop'] = out.plainDefault.line === 'Posted from ' + place + '.';

    // The block overrules the setting.
    out.block = {
      custom: await block({ display: 'map', line: 'custom', lineText: 'Event in' }),
      address: await block({ display: 'map', line: 'address' }),
      none: await block({ display: 'map', line: 'none' }),
      nonePlain: await block({ display: 'plain', line: 'none' }),
      noneLink: await block({ display: 'link', line: 'none' }),
      html: await block({ display: 'plain', line: 'custom', lineText: '<b>Bold</b> &' }),
    };
    expected['the block: own text'] = out.block.custom.line === 'Event in ' + place && out.block.custom.map;
    expected['the block: only the address'] = out.block.address.line === place;
    expected['the block: no line above the map'] = out.block.none.line === null && out.block.none.map;
    expected['the block: text and link keep the address'] = out.block.nonePlain.line === place && out.block.noneLink.line === place;
    expected['the block: own text shown as text, not as HTML'] = out.block.html.line === '<b>Bold</b> & ' + place;

    // The setting for all posts.
    out.saved = await setting('custom', 'Seen at');
    await page.goto(link, { waitUntil: 'load' });
    out.website = await read();
    out.settingInBlock = { follows: await block({ display: 'map' }), emptyText: await block({ display: 'map', line: 'custom', lineText: '' }), default: await block({ display: 'map', line: 'default' }) };
    expected['the setting is saved'] = out.saved.join('|') === 'custom|Seen at';
    expected['the website shows the own text'] = out.website.line === 'Seen at ' + place;
    expected['a block without a choice or text follows the setting'] = out.settingInBlock.follows.line === 'Seen at ' + place && out.settingInBlock.emptyText.line === 'Seen at ' + place;
    expected['a block can bring back the default'] = out.settingInBlock.default.line === 'Posted from ' + place + ':';
    out.savedNone = await setting('none', '');
    await page.goto(link, { waitUntil: 'load' });
    out.websiteNone = await read();
    expected['no line on the website, but the map'] = out.websiteNone.line === null && out.websiteNone.map;

    // The fields of the block in the editor, without saving the post.
    await editor();
    if (await page.$('.components-modal__frame')) { await page.keyboard.press('Escape'); await page.waitForTimeout(500); }
    await page.evaluate(async () => {
      const block = wp.blocks.createBlock('geolocation/location');
      await wp.data.dispatch('core/block-editor').insertBlocks(block);
      await wp.data.dispatch('core/block-editor').selectBlock(block.clientId);
      await wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
    });
    const sidebar = page.locator('.block-editor-block-inspector');
    const select = sidebar.getByLabel('Line with the location');
    await select.waitFor({ timeout: 30000 });
    out.options = await select.locator('option').allInnerTexts();
    out.textField = [await sidebar.getByLabel('Own text').count()];
    await select.selectOption('custom');
    out.textField.push(await sidebar.getByLabel('Own text').count());
    await sidebar.getByLabel('Own text').fill('Event in');
    await page.waitForTimeout(5000);
    out.attributes = await page.evaluate(() => { const a = wp.data.select('core/block-editor').getSelectedBlock().attributes; return [a.line, a.lineText]; });
    out.preview = [];
    for (const frame of page.frames().filter(f => f.url().includes('geolocation_preview') && f.url().includes('Event'))) {
      out.preview.push(await frame.evaluate(() => (document.querySelector('.geolocation-plain, .geolocation-link') || {}).textContent));
    }
    await select.scrollIntoViewIfNeeded();
    await page.screenshot({ path: 'out/location-line-block.png' });
    expected['five choices in the block'] = out.options.length === 5;
    expected['the own text field only for "Own text"'] = out.textField.join() === '0,1';
    expected['the fields set the attributes'] = out.attributes.join('|') === 'custom|Event in';
    expected['the preview shows the own text'] = out.preview.some(t => (t || '').trim() === 'Event in ' + place);
  } finally {
    out.restored = await setting('default', '');
  }
  expected['the default setting restored'] = out.restored.join('|') === 'default|';
  out.errors = errors;
  report(out, expected);
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
