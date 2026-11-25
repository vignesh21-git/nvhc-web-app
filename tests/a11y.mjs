// NVHC demo: automated browser checks (Playwright + axe-core). Project-local only.
// Run: npm run test:a11y   (BASE=http://localhost:8080 by default)
// Automated checks do NOT prove WCAG conformance; manual testing is still required.
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://localhost:8080';
const OUT = 'tests/artifacts';
fs.mkdirSync(OUT, { recursive: true });
const PAGES = [
	'/', '/providers/', '/providers/?language%5B%5D=spanish&accepting=1', '/providers/avery-sample/',
	'/locations/', '/locations/?where=zzz', '/locations/elko-family-medical-dental-center/',
	'/locations/ronald-mcdonald-care-mobile/', '/services/', '/services/dental/',
	'/request-an-appointment/', '/insurance-payment/', '/insurance-payment/sliding-fee-discount/',
	'/about/', '/donate/', '/contact-us/', '/accessibility-statement/', '/espanol/', '/?s=dentist', '/?s=qqqzzz', '/no-such-page/',
];
const results = { axe: [], console: [], reflow: [], keyboard: [], nojs: [], links: [], focus: [], spanish: [] };
let failures = 0;
const fail = (area, msg) => { failures++; results[area].push({ ok: false, msg }); console.log(`FAIL [${area}] ${msg}`); };
const pass = (area, msg) => { results[area].push({ ok: true, msg }); console.log(`ok   [${area}] ${msg}`); };

const browser = await chromium.launch();

// 1. axe + console errors at desktop and mobile
for (const vp of [{ name: 'desktop', width: 1280, height: 900 }, { name: 'mobile', width: 390, height: 844 }]) {
	const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height } });
	const page = await ctx.newPage();
	const errs = [];
	page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text()); });
	page.on('pageerror', (e) => errs.push(String(e)));
	for (const p of PAGES) {
		errs.length = 0;
		await page.goto(BASE + p, { waitUntil: 'networkidle' });
		const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
		const serious = r.violations.filter((v) => ['serious', 'critical'].includes(v.impact) || v.tags.some((t) => /^wcag2/.test(t)));
		if (serious.length) {
			for (const v of serious) fail('axe', `${vp.name} ${p}: ${v.id} (${v.impact}) x${v.nodes.length} — ${v.nodes.slice(0, 2).map((n) => n.target.join(' ')).join(' | ')}`);
		} else pass('axe', `${vp.name} ${p}: 0 WCAG violations (${r.violations.length} best-practice notes, ${r.incomplete.length} needs-review)`);
		const real = errs.filter((e) => !(p.includes('no-such-page') && /status of 404/.test(e))); // the 404 page's own status is expected
		if (real.length) fail('console', `${vp.name} ${p}: ${real.slice(0, 2).join(' | ')}`);
		else pass('console', `${vp.name} ${p}: no JS console errors`);
	}
	await page.screenshot({ path: `${OUT}/home-${vp.name}.png`, fullPage: false });
	await ctx.close();
}

// 2. Reflow at 320 CSS px (SC 1.4.10): no horizontal scrolling
{
	const ctx = await browser.newContext({ viewport: { width: 320, height: 640 } });
	const page = await ctx.newPage();
	for (const p of ['/', '/providers/', '/locations/', '/locations/elko-family-medical-dental-center/', '/providers/avery-sample/', '/insurance-payment/']) {
		await page.goto(BASE + p, { waitUntil: 'networkidle' });
		const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
		over > 1 ? fail('reflow', `${p}: horizontal overflow ${over}px at 320px`) : pass('reflow', `${p}: no horizontal scroll at 320px`);
	}
	await ctx.close();
}

// 3. Keyboard: desktop disclosure menus + mobile menu, Escape closes, focus returns
{
	const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
	const page = await ctx.newPage();
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	await page.keyboard.press('Tab');
	const first = await page.evaluate(() => document.activeElement.textContent.trim());
	/skip to content/i.test(first) ? pass('keyboard', `first Tab stop is the skip link ("${first}")`) : fail('keyboard', `first Tab stop is "${first}", expected skip link`);
	const toggle = page.locator('.nvhc-nav__toggle', { hasText: 'Services' });
	await toggle.focus();
	await page.keyboard.press('Enter');
	const exp1 = await toggle.getAttribute('aria-expanded');
	const vis1 = await page.locator('#' + (await toggle.getAttribute('aria-controls'))).isVisible();
	exp1 === 'true' && vis1 ? pass('keyboard', 'Enter opens Services sub-menu (aria-expanded=true, visible)') : fail('keyboard', `Enter did not open sub-menu (expanded=${exp1}, visible=${vis1})`);
	await page.keyboard.press('Tab');
	const inSub = await page.evaluate(() => !!document.activeElement.closest('.sub-menu'));
	inSub ? pass('keyboard', 'Tab moves into the open sub-menu') : fail('keyboard', 'Tab did not move into sub-menu');
	await page.keyboard.press('Escape');
	const exp2 = await toggle.getAttribute('aria-expanded');
	const focusBack = await page.evaluate(() => document.activeElement.classList.contains('nvhc-nav__toggle'));
	exp2 === 'false' && focusBack ? pass('keyboard', 'Escape closes sub-menu and returns focus to its button') : fail('keyboard', `Escape: expanded=${exp2}, focusBack=${focusBack}`);
	await toggle.click();
	const clickOpen = await toggle.getAttribute('aria-expanded');
	clickOpen === 'true' ? pass('keyboard', 'Click opens sub-menu') : fail('keyboard', 'Click did not open sub-menu');
	await page.mouse.click(5, 800);
	(await toggle.getAttribute('aria-expanded')) === 'false' ? pass('keyboard', 'Click outside closes sub-menu') : fail('keyboard', 'Click outside did not close sub-menu');
	await ctx.close();

	const m = await browser.newContext({ viewport: { width: 390, height: 844 } });
	const mp = await m.newPage();
	await mp.goto(BASE + '/', { waitUntil: 'networkidle' });
	const menuBtn = mp.locator('.nvhc-menu-toggle');
	await menuBtn.focus();
	await mp.keyboard.press('Enter');
	const open = await menuBtn.getAttribute('aria-expanded');
	const navVis = await mp.locator('#nvhc-site-nav').isVisible();
	const firstItem = await mp.evaluate(() => document.activeElement.textContent.trim());
	open === 'true' && navVis ? pass('keyboard', `mobile: Menu opens (focus on "${firstItem}")`) : fail('keyboard', `mobile: menu did not open (expanded=${open}, visible=${navVis})`);
	const donateFirst = await mp.evaluate(() => { const items = [...document.querySelectorAll('#nvhc-site-nav a, #nvhc-site-nav button')].filter((e) => e.offsetParent); return items.slice(0, 2).map((e) => e.textContent.trim()); });
	/Donate/.test(donateFirst.join(' ')) ? pass('keyboard', `mobile: Donate is first menu item after Close (${donateFirst.join(' / ')})`) : fail('keyboard', `mobile: first items ${donateFirst.join(' / ')}`);
	await mp.keyboard.press('Escape');
	const closed = await menuBtn.getAttribute('aria-expanded');
	const focusMenu = await mp.evaluate(() => document.activeElement.classList.contains('nvhc-menu-toggle'));
	closed === 'false' && focusMenu ? pass('keyboard', 'mobile: Escape closes menu, focus returns to Menu button') : fail('keyboard', `mobile: Escape closed=${closed} focusBack=${focusMenu}`);
	const esVisible = await mp.locator('.nvhc-lang--mobile a[lang="es"]').isVisible();
	const apptVisible = await mp.locator('.nvhc-header__appointment-mobile a').isVisible();
	esVisible && apptVisible ? pass('keyboard', 'mobile: Español and Request an Appointment visible without opening the menu') : fail('keyboard', `mobile: es=${esVisible} appt=${apptVisible}`);
	await m.close();
}

// 4. JavaScript disabled: finders, pagination-free filtering, nav reachable
{
	const ctx = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
	const page = await ctx.newPage();
	await page.goto(BASE + '/locations/', { waitUntil: 'load' });
	await page.fill('#f-where', 'Henderson');
	await page.click('button:has-text("Show results")');
	await page.waitForLoadState('load');
	const h = (await page.textContent('#nvhc-results-title')).trim();
	/^1 location/.test(h) && page.url().includes('where=Henderson') ? pass('nojs', `location finder without JS: "${h}", URL ${new URL(page.url()).search}`) : fail('nojs', `location finder: "${h}" ${page.url()}`);
	await page.goto(BASE + '/providers/', { waitUntil: 'load' });
	await page.check('input[name="language[]"][value="spanish"]');
	await page.check('input[name="telehealth"]');
	await page.click('button:has-text("Show results")');
	await page.waitForLoadState('load');
	const h2 = (await page.textContent('#nvhc-results-title')).trim();
	const chips = await page.locator('.nvhc-active-filters li').count();
	/^\d+ provider/.test(h2) && chips === 2 ? pass('nojs', `provider finder without JS: "${h2}", ${chips} removable chips`) : fail('nojs', `provider finder: "${h2}" chips=${chips}`);
	await page.click('.nvhc-active-filters li:first-child a');
	await page.waitForLoadState('load');
	(await page.locator('.nvhc-active-filters li').count()) === 1 ? pass('nojs', 'removing a chip drops exactly one filter') : fail('nojs', 'chip removal failed');
	const navVisible = await page.locator('#nvhc-site-nav a', { hasText: 'Find a Location' }).isVisible();
	const subVisible = await page.locator('#nvhc-site-nav .sub-menu a', { hasText: 'Dental' }).isVisible();
	navVisible && subVisible ? pass('nojs', 'navigation and sub-menu links visible and reachable without JS') : fail('nojs', `nav without JS: top=${navVisible} sub=${subVisible}`);
	await ctx.close();
}

// 5. Broken internal links (crawl demo pages)
{
	const ctx = await browser.newContext();
	const page = await ctx.newPage();
	const seen = new Set();
	for (const p of PAGES.filter((x) => !x.includes('no-such'))) {
		await page.goto(BASE + p, { waitUntil: 'load' });
		const hrefs = await page.$$eval('a[href]', (as) => as.map((a) => a.href));
		hrefs.filter((h) => h.startsWith(BASE) && !h.includes('#') && !h.includes('/wp-admin') && !h.includes('/wp-login')).forEach((h) => seen.add(h.split('#')[0]));
	}
	let broken = 0;
	for (const url of seen) {
		const r = await ctx.request.get(url, { maxRedirects: 5 });
		if (r.status() >= 400) { broken++; fail('links', `${r.status()} ${url}`); }
	}
	if (!broken) pass('links', `${seen.size} internal links checked, 0 broken`);
	await ctx.close();
}

// 6. Focus visibility: every focusable element in header + finder shows an outline when focused via keyboard
{
	const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
	const page = await ctx.newPage();
	await page.goto(BASE + '/providers/', { waitUntil: 'networkidle' });
	let missing = [];
	for (let i = 0; i < 40; i++) {
		await page.keyboard.press('Tab');
		const info = await page.evaluate(() => { const el = document.activeElement; const cs = getComputedStyle(el); return { tag: el.tagName, text: (el.textContent || el.value || '').trim().slice(0, 30), outline: cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) >= 2 }; });
		if (!info.outline && info.tag !== 'BODY') missing.push(`${info.tag} "${info.text}"`);
	}
	missing.length ? fail('focus', `no visible outline on: ${missing.slice(0, 5).join(', ')}`) : pass('focus', 'first 40 Tab stops on /providers/ all show a ≥2px focus outline');
	await ctx.close();
}

// 7. Spanish resilience: ~40% longer strings in header/nav/buttons must not overflow at 390px or 1280px
{
	for (const w of [390, 1280]) {
		const ctx = await browser.newContext({ viewport: { width: w, height: 844 } });
		const page = await ctx.newPage();
		await page.goto(BASE + '/', { waitUntil: 'networkidle' });
		await page.evaluate(() => {
			const map = { 'Request an Appointment': 'Solicitar una cita médica', 'Donate': 'Hacer una donación', 'Find a Location': 'Buscar una ubicación', 'Find a Provider': 'Buscar un proveedor médico', 'Services': 'Servicios de salud', 'Patients & Visitors': 'Pacientes y visitantes', 'About NVHC': 'Acerca de NVHC', 'Search': 'Buscar en el sitio' };
			document.documentElement.lang = 'es';
			document.querySelectorAll('a, button, .nvhc-tile__label, .nvhc-tile__hint, h1, h2').forEach((el) => {
				if (el.children.length === 0 && map[el.textContent.trim()]) el.textContent = map[el.textContent.trim()];
				else if (el.children.length === 0 && el.textContent.trim().length > 3) el.textContent = el.textContent + ' ' + el.textContent.slice(0, Math.ceil(el.textContent.length * 0.4));
			});
		});
		const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
		const clipped = await page.evaluate(() => [...document.querySelectorAll('.nvhc-btn, .nvhc-tile, .nvhc-nav a, .nvhc-nav__toggle')].filter((e) => e.scrollWidth > e.clientWidth + 1).length);
		over > 1 || clipped ? fail('spanish', `${w}px: overflow ${over}px, ${clipped} clipped controls with longer text`) : pass('spanish', `${w}px: longer Spanish-length text wraps without overflow or clipping`);
		await page.screenshot({ path: `${OUT}/home-es-${w}.png` });
		await ctx.close();
	}
}

await browser.close();
fs.writeFileSync(`${OUT}/results.json`, JSON.stringify(results, null, 2));
console.log(`\n${failures ? failures + ' FAILURE(S)' : 'ALL CHECKS PASSED'} — details in ${OUT}/results.json`);
process.exit(failures ? 1 : 0);
