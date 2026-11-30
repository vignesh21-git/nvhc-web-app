// NVHC demo: automated browser checks (Playwright + axe-core). Project-local only.
// Run: npm run test:a11y   (BASE=http://localhost:8080 by default)
// Runs in reduced-motion mode: checks the resting state visitors read and use. Motion itself is covered by tests/motion.mjs.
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
	'/about/', '/donate/', '/contact-us/', '/patient-portal/', '/careers/', '/accessibility-statement/', '/espanol/', '/?s=dentist', '/?s=qqqzzz', '/no-such-page/',
	// Spanish mode last: ?lang=es sets a cookie that persists in the browser context.
	'/?lang=es', '/providers/?lang=es', '/locations/elko-family-medical-dental-center/?lang=es', '/services/dental/?lang=es',
	'/request-an-appointment/?lang=es', '/contact-us/?lang=es', '/espanol/?lang=es',
];
const results = { axe: [], console: [], reflow: [], keyboard: [], nojs: [], links: [], focus: [], spanish: [], states: [], perf: [] };
let failures = 0;
const fail = (area, msg) => { failures++; results[area].push({ ok: false, msg }); console.log(`FAIL [${area}] ${msg}`); };
const pass = (area, msg) => { results[area].push({ ok: true, msg }); console.log(`ok   [${area}] ${msg}`); };

const browser = await chromium.launch();

// 1. axe + console errors at desktop and mobile
for (const vp of [{ name: 'desktop', width: 1280, height: 900 }, { name: 'mobile', width: 390, height: 844 }]) {
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: vp.width, height: vp.height } });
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
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 320, height: 640 } });
	const page = await ctx.newPage();
	for (const p of ['/', '/providers/', '/locations/', '/locations/elko-family-medical-dental-center/', '/providers/avery-sample/', '/insurance-payment/']) {
		await page.goto(BASE + p, { waitUntil: 'networkidle' });
		const over = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
		over > 1 ? fail('reflow', `${p}: horizontal overflow ${over}px at 320px`) : pass('reflow', `${p}: no horizontal scroll at 320px`);
	}
	await ctx.close();
}

// 2b. Responsive review widths (1440 / 1024 / 768 / 390): no horizontal scroll, nothing clipped past the
//     viewport (footer copyright, hero, cards), hero art never overlaps the headline.
{
	for (const w of [1440, 1024, 768, 390]) {
		const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: w, height: 900 } });
		const page = await ctx.newPage();
		const bad = [];
		for (const p of ['/', '/providers/', '/locations/', '/services/', '/about/', '/request-an-appointment/']) {
			await page.goto(BASE + p, { waitUntil: 'networkidle' });
			const m = await page.evaluate(() => {
				const W = document.documentElement.clientWidth;
				const clipped = [...document.querySelectorAll('body *')].filter((e) => !e.closest('.screen-reader-text, .nvhc-skip') && e.offsetParent !== null && e.getBoundingClientRect().right > W + 1).length;
				const art = document.querySelector('.nvhc-hero-art'); const h1 = document.querySelector('.nvhc-hero h1');
				const overlap = art && h1 && getComputedStyle(art).display !== 'none' ? art.getBoundingClientRect().left < h1.getBoundingClientRect().right : false;
				return { over: document.documentElement.scrollWidth - W, clipped, overlap };
			});
			if (m.over > 1 || m.clipped || m.overlap) bad.push(`${p} overflow=${m.over} clipped=${m.clipped} artOverlap=${m.overlap}`);
		}
		bad.length ? fail('reflow', `${w}px: ${bad.join('; ')}`) : pass('reflow', `${w}px: 6 key pages — no horizontal scroll, nothing clipped, hero art clear of headline`);
		await ctx.close();
	}
}

// 2c. Header 1024–1440px: logo, language, Donate and Request an Appointment on ONE row; compact search
//     (1024–1199) opens as a panel, focuses its field, closes with Escape; nothing shifts or overflows.
{
	const issues = [];
	for (const w of [1024, 1100, 1199, 1200, 1280, 1440]) {
		const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: w, height: 900 } });
		const page = await ctx.newPage();
		await page.goto(BASE + '/', { waitUntil: 'networkidle' });
		await page.evaluate(() => document.fonts.ready);
		const h = await page.evaluate(() => Math.round(document.querySelector('.nvhc-masthead').getBoundingClientRect().height));
		const ctas = await page.evaluate(() => ['.nvhc-header__actions .nvhc-btn--donate', '.nvhc-header__actions .nvhc-btn--primary', '.nvhc-lang--desktop'].every((s) => { const e = document.querySelector(s); return e && e.offsetParent !== null; }));
		if (h > 90 || !ctas) issues.push(`${w}px masthead ${h}px, CTAs+language visible=${ctas}`);
		if (w < 1200) {
			const t = page.locator('.nvhc-search-toggle');
			await t.focus(); await page.keyboard.press('Enter');
			const open = await page.evaluate(() => ({ exp: document.querySelector('.nvhc-search-toggle').getAttribute('aria-expanded'), focus: document.activeElement.id, h: Math.round(document.querySelector('.nvhc-masthead').getBoundingClientRect().height), over: document.documentElement.scrollWidth - document.documentElement.clientWidth }));
			await page.keyboard.press('Escape');
			const closed = await page.evaluate(() => ({ exp: document.querySelector('.nvhc-search-toggle').getAttribute('aria-expanded'), back: document.activeElement.classList.contains('nvhc-search-toggle') }));
			if (open.exp !== 'true' || open.focus !== 'nvhc-search-header' || open.h > 90 || open.over > 1 || closed.exp !== 'false' || !closed.back) issues.push(`${w}px compact search: ${JSON.stringify({ open, closed })}`);
		}
		await ctx.close();
	}
	issues.length ? fail('reflow', `header: ${issues.join('; ')}`) : pass('reflow', 'header single row 1024–1440px with language, Donate and Request an Appointment visible; compact search (1024–1199) opens, focuses, closes with Esc, no shift');
}

// 3. Keyboard: desktop disclosure menus + mobile menu, Escape closes, focus returns
{
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 900 } });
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

	const m = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 390, height: 844 } });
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
	const ctx = await browser.newContext({ reducedMotion: 'reduce', javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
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
	const ctx = await browser.newContext({ reducedMotion: 'reduce' });
	const page = await ctx.newPage();
	const seen = new Set();
	for (const p of PAGES.filter((x) => !x.includes('no-such'))) {
		await page.goto(BASE + p, { waitUntil: 'load' });
		const hrefs = await page.$$eval('a[href]', (as) => as.map((a) => (typeof a.href === 'string' ? a.href : new URL(a.href.baseVal, location.href).href))); // SVG links (map pins) too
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
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 900 } });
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
		const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: w, height: 844 } });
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

// 8. S-1: contrast in RENDERED component states (default / hover / focus), measured on real elements.
//    Text vs effective background >= 4.5 (>= 3 for large text); focus outline vs page background >= 3.
{
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 900 } });
	const page = await ctx.newPage();
	const targets = [
		['/', ['.nvhc-btn--primary', '.nvhc-btn--donate', '.nvhc-nav__toggle', '.nvhc-nav__list > li > a', '.nvhc-tile', '.nvhc-tile--primary', '.nvhc-hero-links a', '.nvhc-footer a:not(.nvhc-logo)', '.nvhc-lang a', '.nvhc-utility a', '.nvhc-alert__dismiss', '.nvhc-btn--donate-solid', '.nvhc-card h3 a']],
		['/providers/?language%5B%5D=spanish', ['.nvhc-btn--secondary', '.nvhc-chip a', '.nvhc-badge--yes', '.nvhc-badge--neutral', '.nvhc-demo-label', '.nvhc-breadcrumbs a', '.nvhc-filters .nvhc-check', '.nvhc-input']],
		['/locations/', ['.nvhc-badge--type', '.nvhc-card--location h3 a', '.nvhc-pagination a, .nvhc-card__actions a']],
		['/locations/elko-family-medical-dental-center/', ['.nvhc-panel a', '.nvhc-source a']],
	];
	const measure = (sel) => page.evaluate((s) => {
		const el = document.querySelector(s); if (!el) return null;
		const parse = (c) => { const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null; const [r, g, b, a = 1] = m[1].split(',').map(Number); return { r, g, b, a }; };
		const lum = ({ r, g, b }) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
		const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
		const bgOf = (n) => { for (let e = n; e; e = e.parentElement) { const c = parse(getComputedStyle(e).backgroundColor); if (c && c.a > 0.5) return c; } return { r: 255, g: 255, b: 255, a: 1 }; };
		const cs = getComputedStyle(el); const fg = parse(cs.color); const bg = bgOf(el);
		const large = parseFloat(cs.fontSize) >= 24 || (parseFloat(cs.fontSize) >= 18.66 && parseInt(cs.fontWeight, 10) >= 700);
		const out = { text: ratio(fg, bg), need: large ? 3 : 4.5 };
		if (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) out.outline = ratio(parse(cs.outlineColor), bgOf(el.parentElement));
		return out;
	}, sel);
	let bad = 0, n = 0;
	for (const [url, sels] of targets) {
		await page.goto(BASE + url, { waitUntil: 'networkidle' });
		for (const s of sels) {
			if (!(await page.$(s))) { fail('states', `${url}: selector ${s} not found`); bad++; continue; }
			await page.mouse.move(0, 0);
			const d = await measure(s); n++;
			await page.hover(s).catch(() => {}); await page.waitForTimeout(250); const h = await measure(s); n++; // let hover transitions settle
			await page.evaluate((x) => document.querySelector(x).focus({ focusVisible: true }), s).catch(() => {}); const f = await measure(s); n++; // keyboard-style focus (:focus-visible)
			for (const [state, m] of [['default', d], ['hover', h], ['focus', f]]) {
				if (m.text < m.need) { bad++; fail('states', `${url} ${s} [${state}] text contrast ${m.text.toFixed(2)} < ${m.need}`); }
				if (state === 'focus' && m.outline !== undefined && m.outline < 3) { bad++; fail('states', `${url} ${s} [focus] outline contrast ${m.outline.toFixed(2)} < 3`); }
			}
		}
	}
	if (!bad) pass('states', `${n} rendered states measured (default/hover/focus on ${targets.reduce((a, t) => a + t[1].length, 0)} components): all text >= AA, focus outlines >= 3:1`);
	await ctx.close();
}

// 8b. Brand regression: no Astra default blue on any button in hover/focus/open state (found in demo-capture review).
{
	const blues = ['rgb(4, 92, 180)', 'rgb(4, 108, 214)', 'rgb(8, 70, 133)'];
	const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1280, height: 900 } });
	const page = await ctx.newPage();
	let hits = [];
	for (const u of ['/', '/providers/', '/?s=dentist']) {
		await page.goto(BASE + u, { waitUntil: 'networkidle' });
		const n = await page.$$eval('button', (bs) => bs.length);
		for (let i = 0; i < n; i++) {
			const b = (await page.$$('button'))[i];
			if (!(await b.isVisible())) continue;
			await b.hover(); await b.focus(); await page.waitForTimeout(220);
			const c = await b.evaluate((e) => [getComputedStyle(e).backgroundColor, getComputedStyle(e).color, e.textContent.trim().slice(0, 24)]);
			if (blues.includes(c[0]) || blues.includes(c[1])) hits.push(`${u} "${c[2]}" ${c[0]}`);
		}
	}
	const m = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 390, height: 844 } }); const mp = await m.newPage();
	await mp.goto(BASE + '/', { waitUntil: 'networkidle' }); await mp.click('.nvhc-menu-toggle');
	for (const b of await mp.$$('#nvhc-site-nav button')) { if (!(await b.isVisible())) continue; await b.hover(); await mp.waitForTimeout(220); const bg = await b.evaluate((e) => getComputedStyle(e).backgroundColor); if (blues.includes(bg)) hits.push(`mobile menu button ${bg}`); }
	hits.length ? fail('states', `Astra default blue rendered: ${hits.slice(0, 4).join('; ')}`) : pass('states', 'no Astra default blue on any visible button (hover/focus, desktop + open mobile menu)');
	await ctx.close(); await m.close();
}

// 9. Performance budgets (indicative: local PHP dev server, no CDN/caching). Mobile viewport.
{
	const budgets = { lcp: 2500, cls: 0.1, kb: 1500, requests: 60 };
	for (const p of ['/', '/providers/', '/locations/', '/locations/elko-family-medical-dental-center/']) {
		const ctx = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 390, height: 844 } });
		const page = await ctx.newPage();
		await page.addInitScript(() => {
			window.__lcp = 0; window.__cls = 0;
			new PerformanceObserver((l) => { for (const e of l.getEntries()) window.__lcp = e.startTime; }).observe({ type: 'largest-contentful-paint', buffered: true });
			new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__cls += e.value; }).observe({ type: 'layout-shift', buffered: true });
		});
		await page.goto(BASE + p, { waitUntil: 'networkidle' });
		await page.waitForTimeout(300);
		const m = await page.evaluate(() => { const res = performance.getEntriesByType('resource'); const nav = performance.getEntriesByType('navigation')[0]; const bytes = res.reduce((a, r) => a + (r.transferSize || r.encodedBodySize || 0), 0) + (nav ? nav.transferSize || nav.encodedBodySize : 0); const js = res.filter((r) => r.initiatorType === 'script').reduce((a, r) => a + (r.encodedBodySize || 0), 0); const fonts = res.filter((r) => /\.(woff2?|ttf|otf)(\?|$)/.test(r.name)).length; const thirdParty = res.filter((r) => !r.name.startsWith(location.origin)).map((r) => new URL(r.name).host); return { lcp: Math.round(window.__lcp), cls: +window.__cls.toFixed(3), kb: Math.round(bytes / 1024), requests: res.length + 1, jsKb: Math.round(js / 1024), fonts, thirdParty: [...new Set(thirdParty)] }; });
		const over = Object.keys(budgets).filter((k) => m[k] > budgets[k]);
		const msg = `${p}: LCP ${m.lcp}ms, CLS ${m.cls}, ${m.kb} KB, ${m.requests} requests, JS ${m.jsKb} KB, web fonts ${m.fonts}, third-party hosts [${m.thirdParty.join(', ')}]`;
		over.length || m.thirdParty.length ? fail('perf', `${msg} — over budget: ${over.join(', ') || 'third-party requests'}`) : pass('perf', msg);
		await ctx.close();
	}
}

await browser.close();
fs.writeFileSync(`${OUT}/results.json`, JSON.stringify(results, null, 2));
console.log(`\n${failures ? failures + ' FAILURE(S)' : 'ALL CHECKS PASSED'} — details in ${OUT}/results.json`);
process.exit(failures ? 1 : 0);
