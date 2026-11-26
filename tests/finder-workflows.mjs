// End-to-end patient workflows with JavaScript ON, desktop + phone (complements the no-JS checks in a11y.mjs).
// Run: PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
import { chromium } from 'playwright';

const BASE = process.env.BASE || 'http://localhost:8080';
let fails = 0;
const ok = (c, m) => { console.log(`${c ? 'ok  ' : 'FAIL'} ${m}`); if (!c) fails++; };
const browser = await chromium.launch();

for (const [vp, width, height] of [['desktop', 1280, 900], ['phone', 390, 844]]) {
	const page = await (await browser.newContext({ viewport: { width, height } })).newPage();
	const count = async () => (await page.textContent('#nvhc-results-title')).trim();
	const openFilters = async () => { if (!(await page.evaluate(() => document.querySelector('details.nvhc-filters').open))) await page.click('.nvhc-filters summary'); };

	// 1. Location: home tile -> finder -> city search -> type filter -> chip removal -> detail -> provider -> appointment.
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	await page.click('.nvhc-tile:has-text("Find a Location")'); await page.waitForLoadState('networkidle');
	ok(page.url().endsWith('/locations/') && /^7 locations/.test(await count()), `${vp}: home tile opens location finder with all 7 locations`);
	await openFilters();
	await page.fill('#f-where', 'Las Vegas'); await page.click('button:has-text("Show results")'); await page.waitForLoadState('networkidle');
	ok(/^3 locations/.test(await count()), `${vp}: city "Las Vegas" -> ${await count()} (substring match includes N. Las Vegas)`);
	await openFilters();
	await page.check('input[name="type[]"][value="wic-office"]'); await page.click('button:has-text("Show results")'); await page.waitForLoadState('networkidle');
	ok(/^1 location/.test(await count()) && (await page.locator('.nvhc-active-filters li').count()) === 2, `${vp}: + WIC Office -> ${await count()}, 2 chips`);
	await page.click('.nvhc-active-filters li:has-text("WIC") a'); await page.waitForLoadState('networkidle');
	ok(/^3 locations/.test(await count()), `${vp}: removing the WIC chip restores ${await count()}`);
	await page.goto(BASE + '/locations/?where=89801', { waitUntil: 'networkidle' });
	await page.click('.nvhc-card--location h3 a'); await page.waitForLoadState('networkidle');
	ok(/elko/.test(page.url()) && (await page.locator('.nvhc-card--provider').count()) === 4, `${vp}: ZIP 89801 -> Elko page lists 4 providers automatically`);
	await page.click('.nvhc-card--provider h3 a >> nth=0'); await page.waitForLoadState('networkidle');
	ok(await page.locator('.nvhc-demo-label').first().isVisible(), `${vp}: provider profile shows the demonstration-data label`);
	await page.click('aside .nvhc-btn--primary:has-text("Request an Appointment")'); await page.waitForLoadState('networkidle');
	ok(/request-an-appointment/.test(page.url()) && (await page.locator('a[href^="tel:"]').count()) > 0 && (await page.locator('form:not([role="search"])').count()) === 0, `${vp}: appointment page = phone path, no data-entry form`);

	// 2. Provider filters: Spanish + accepting new patients; telehealth; empty state recovery.
	await page.goto(BASE + '/providers/', { waitUntil: 'networkidle' });
	await openFilters();
	await page.check('input[name="language[]"][value="spanish"]'); await page.check('input[name="accepting"]'); await page.click('button:has-text("Show results")'); await page.waitForLoadState('networkidle');
	ok(/^4 providers/.test(await count()), `${vp}: Spanish + accepting new patients -> ${await count()}`);
	await page.goto(BASE + '/providers/?service=dental&telehealth=1', { waitUntil: 'networkidle' });
	ok(/^0 providers/.test(await count()) && (await page.locator('.nvhc-empty a').count()) >= 2, `${vp}: impossible combination -> empty state with recovery links`);
	await page.click('.nvhc-empty a:has-text("Remove")'); await page.waitForLoadState('networkidle');
	ok(/^5 providers/.test(await count()), `${vp}: one click in the empty state (remove Dental) recovers results: ${await count()} with telehealth`);

	// 3. Services hub -> service -> "where to get it" -> filtered finder.
	await page.goto(BASE + '/services/', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-svc-icon').count()) === 4, `${vp}: services hub shows 4 cards with icons`);
	await page.click('.nvhc-card--service h2 a:has-text("Pharmacy")'); await page.waitForLoadState('networkidle');
	await page.click('a:has-text("Filter locations by this service")'); await page.waitForLoadState('networkidle');
	ok(/service=pharmacy/.test(page.url()) && /^1 location/.test(await count()), `${vp}: Pharmacy -> locations offering it (${await count()})`);

	// 4. Search with synonyms -> top task.
	await page.goto(BASE + '/?s=dentist', { waitUntil: 'networkidle' });
	await page.click('#nvhc-top-tasks ~ ul a:has-text("Find a location offering Dental")');
	await page.waitForLoadState('networkidle');
	ok(/service=dental/.test(page.url()), `${vp}: search "dentist" -> top task -> dental locations`);
	await page.context().close();
}
await browser.close();
console.log(fails ? `${fails} FAILURE(S)` : 'ALL WORKFLOWS PASSED');
process.exit(fails ? 1 : 0);
