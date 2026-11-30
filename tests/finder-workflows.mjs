// End-to-end patient workflows with JavaScript ON, desktop + phone (complements the no-JS checks in a11y.mjs).
// Run: PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
import { chromium } from 'playwright';

const BASE = process.env.BASE || 'http://localhost:8080';
let fails = 0;
const ok = (c, m) => { console.log(`${c ? 'ok  ' : 'FAIL'} ${m}`); if (!c) fails++; };
const browser = await chromium.launch();

for (const [vp, width, height] of [['desktop', 1280, 900], ['phone', 390, 844]]) {
	const page = await (await browser.newContext({ reducedMotion: 'reduce', viewport: { width, height } })).newPage();
	const count = async () => (await page.textContent('#nvhc-results-title')).trim();
	const openFilters = async () => { if (!(await page.evaluate(() => document.querySelector('details.nvhc-filters').open))) await page.click('.nvhc-filters summary'); };

	// 1. Location: home tile -> finder -> city search -> type filter -> chip removal -> detail -> provider -> appointment.
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	await page.click('.nvhc-tile:has-text("Find a Location")'); await page.waitForLoadState('networkidle');
	ok(page.url().endsWith('/locations/') && /^25 locations/.test(await count()), `${vp}: home tile opens location finder with all 25 locations`);
	await openFilters();
	await page.fill('#f-where', 'Las Vegas'); await page.click('button:has-text("Show results")'); await page.waitForLoadState('networkidle');
	ok(/^10 locations/.test(await count()), `${vp}: city "Las Vegas" -> ${await count()} (substring match includes N. Las Vegas)`);
	await openFilters();
	await page.check('input[name="type[]"][value="wic-office"]'); await page.click('button:has-text("Show results")'); await page.waitForLoadState('networkidle');
	ok(/^6 locations/.test(await count()) && (await page.locator('.nvhc-active-filters li').count()) === 2, `${vp}: + WIC Office -> ${await count()}, 2 chips`);
	await page.click('.nvhc-active-filters li:has-text("WIC") a'); await page.waitForLoadState('networkidle');
	ok(/^10 locations/.test(await count()), `${vp}: removing the WIC chip restores ${await count()}`);
	await page.goto(BASE + '/locations/', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-map .nvhc-pin').count()) === 20 && /20 of 25/.test(await page.textContent('.nvhc-map figcaption')), `${vp}: map pins all 20 fixed locations across result pages (5 mobile programs disclosed, not pinned)`);
	await page.locator('.nvhc-pin[aria-label^="3:"]').focus();
	ok(await page.locator('.nvhc-card--location.is-highlighted .nvhc-map-num:text("3")').count() === 1, `${vp}: focusing pin 3 highlights result card 3`);
	await page.goto(BASE + '/locations/?type%5B%5D=wic-office', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-pin').count()) === 6, `${vp}: map follows filters (WIC only -> 6 pins)`);
	await page.goto(BASE + '/locations/?where=89119', { waitUntil: 'networkidle' });
	await page.click('.nvhc-pin'); await page.waitForLoadState('networkidle');
	ok(/wic-cambridge/.test(page.url()) && (await page.locator('.nvhc-minimap').count()) === 1, `${vp}: pin opens the location page, which shows its own mini map`);
	await page.goto(BASE + '/locations/henderson-family-health-center/', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-hours .is-today').count()) === 1 && /Sample hours/.test(await page.textContent('.nvhc-hours-note')) && (await page.locator('.nvhc-open').count()) === 1, `${vp}: sample hours: table with today highlighted, open/closed status, labelled as sample`);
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
	ok(/service=pharmacy/.test(page.url()) && /^2 locations/.test(await count()), `${vp}: Pharmacy -> locations offering it (${await count()})`);

	// 3b. Service page: header action -> filtered finder; steps, map and other services present.
	await page.goto(BASE + '/services/pharmacy/', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-steps > li').count()) === 3 && (await page.locator('#svc-where .nvhc-pin').count()) === 2 && (await page.locator('.nvhc-svc-others a').count()) === 3, `${vp}: pharmacy page shows 3 steps, 2 map pins and 3 other services`);
	await page.click('.nvhc-svc-hero__actions .nvhc-btn'); await page.waitForLoadState('networkidle');
	ok(/service=pharmacy/.test(page.url()) && /^2 locations/.test(await count()), `${vp}: service header "Find a location" opens the finder filtered to pharmacy (${await count()})`);

	// 4. Search with synonyms -> top task.
	await page.goto(BASE + '/?s=dentist', { waitUntil: 'networkidle' });
	await page.click('#nvhc-top-tasks ~ ul a:has-text("Find a location offering Dental")');
	await page.waitForLoadState('networkidle');
	ok(/service=dental/.test(page.url()), `${vp}: search "dentist" -> top task -> dental locations`);

	// 5. Patient Portal: home tile -> placeholder page (until NVHC configures MyChart) -> appointment options.
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	await page.click('.nvhc-tile:has-text("Patient Portal")'); await page.waitForLoadState('networkidle');
	ok(/patient-portal/.test(page.url()) && /Demonstration placeholder/.test(await page.textContent('main')), `${vp}: Patient Portal tile -> labelled placeholder page`);
	await page.goto(BASE + '/request-an-appointment/', { waitUntil: 'networkidle' });
	ok((await page.locator('.nvhc-options--steps > .nvhc-option').count()) === 3, `${vp}: appointment page shows 3 options (call, portal, find a center)`);

	// 6. Contact form: errors (incl. health details blocked) -> fix -> confirmation; nothing sent.
	await page.goto(BASE + '/contact-us/', { waitUntil: 'networkidle' });
	await page.fill('#nvhc-cf-name', 'Ana'); await page.fill('#nvhc-cf-email', 'ana@'); await page.fill('#nvhc-cf-message', 'Please refill my prescription, DOB 04/12/1980');
	await Promise.all([page.waitForNavigation(), page.click('.nvhc-contact-form button[type=submit]')]);
	const summary = await page.textContent('#nvhc-contact-errors');
	ok(/email address/.test(summary) && /topic/.test(summary) && /For your privacy/.test(summary) && /medical information/.test(summary), `${vp}: contact form lists 4 errors, incl. health details blocked`);
	ok(await page.evaluate(() => document.activeElement.id === 'nvhc-contact-errors'), `${vp}: focus moves to the error summary`);
	ok((await page.locator('#nvhc-cf-email[aria-invalid="true"]').count()) === 1 && (await page.inputValue('#nvhc-cf-name')) === 'Ana', `${vp}: invalid fields marked, valid input kept`);
	await page.fill('#nvhc-cf-email', 'ana@example.com'); await page.selectOption('#nvhc-cf-topic', 'general'); await page.fill('#nvhc-cf-message', 'Is there parking at the Elko center?'); await page.check('#nvhc-cf-ack');
	await Promise.all([page.waitForNavigation(), page.click('.nvhc-contact-form button[type=submit]')]);
	ok(/not sent, stored or logged/.test(await page.textContent('#nvhc-contact-confirm')) && await page.evaluate(() => document.activeElement.id === 'nvhc-contact-confirm'), `${vp}: valid message -> focused confirmation (demo: not sent or stored)`);

	// 7. Spanish: switch stays on the same page, is remembered, filters work, and switches back (last: sets a cookie).
	await page.goto(BASE + '/providers/', { waitUntil: 'networkidle' });
	await page.click('.nvhc-lang a[hreflang="es"] >> visible=true'); await page.waitForLoadState('networkidle');
	ok(/\/providers\/\?lang=es/.test(page.url()) && (await page.getAttribute('html', 'lang')) === 'es-ES' && /Buscar un proveedor/.test(await page.textContent('h1')), `${vp}: Español keeps the provider finder and shows it in Spanish`);
	ok(await page.locator('.nvhc-translation-notice').isVisible(), `${vp}: Spanish pages disclose automated translation`);
	await openFilters();
	await page.check('input[name="language[]"][value="spanish"]'); await page.check('input[name="accepting"]'); await page.click('button:has-text("Mostrar resultados")'); await page.waitForLoadState('networkidle');
	ok(/^4 proveedores/.test(await count()), `${vp}: Spanish filters work (${await count()})`);
	await page.goto(BASE + '/services/dental/', { waitUntil: 'networkidle' });
	ok((await page.getAttribute('html', 'lang')) === 'es-ES' && /Atención dental/.test(await page.textContent('main')), `${vp}: language is remembered on the next page (service content in Spanish)`);
	await page.click('.nvhc-lang a[hreflang="en"] >> visible=true'); await page.waitForLoadState('networkidle');
	ok((await page.getAttribute('html', 'lang')) === 'en-US' && /services\/dental/.test(page.url()), `${vp}: English switches back on the same page`);
	await page.context().close();
}
await browser.close();
console.log(fails ? `${fails} FAILURE(S)` : 'ALL WORKFLOWS PASSED');
process.exit(fails ? 1 : 0);
