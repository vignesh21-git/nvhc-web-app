// Motion and scroll effects (assets/js/motion.js) with motion ENABLED, desktop + phone.
// The other browser suites run in reduced-motion mode (resting state); this one checks the motion itself
// never hides content, never delays keyboard users, and never shifts layout.
// Run: PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/motion.mjs
import { chromium } from 'playwright';

const BASE = process.env.BASE || 'http://localhost:8080';
let fails = 0;
const ok = (c, m) => { console.log(`${c ? 'ok  ' : 'FAIL'} ${m}`); if (!c) fails++; };
const browser = await chromium.launch();
const settle = (page, ms = 900) => page.waitForTimeout(ms);
const scrollThrough = async (page, to, step = 220) => { for (let y = 0; y < to; y += step) { await page.mouse.wheel(0, step); await page.waitForTimeout(50); } };

for (const [vp, width, height] of [['desktop', 1280, 900], ['phone', 390, 844]]) {
	const ctx = await browser.newContext({ viewport: { width, height } });
	await ctx.addInitScript(() => { window.__cls = 0; new PerformanceObserver((l) => l.getEntries().forEach((e) => { if (!e.hadRecentInput) window.__cls += e.value; })).observe({ type: 'layout-shift', buffered: true }); });
	const page = await ctx.newPage();
	const errs = [];
	page.on('pageerror', (e) => errs.push(String(e)));
	page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text()); });

	// 1. Home: nothing on screen is hidden at load; scrolling reveals everything; no layout shift.
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	const load = await page.evaluate(() => ({
		motion: document.documentElement.classList.contains('nvhc-motion'),
		targets: document.querySelectorAll('[data-reveal]').length,
		hiddenOnScreen: [...document.querySelectorAll('[data-reveal]')].filter((e) => e.getBoundingClientRect().top < innerHeight * 0.9).length,
	}));
	ok(load.motion && load.targets > 0 && load.hiddenOnScreen === 0, `${vp}: ${load.targets} blocks set to reveal, none of them on screen at load`);
	await scrollThrough(page, await page.evaluate(() => document.body.scrollHeight));
	await settle(page, 1200);
	const left = await page.evaluate(() => [...document.querySelectorAll('[data-reveal]')].filter((e) => !e.classList.contains('is-in') || getComputedStyle(e).opacity !== '1').length);
	ok(left === 0, `${vp}: every block is fully visible after scrolling to the end (${left} left)`);
	ok((await page.evaluate(() => window.__cls)) < 0.1, `${vp}: layout shift while scrolling ${(await page.evaluate(() => window.__cls)).toFixed(3)} < 0.1`);
	ok((await page.evaluate(() => [...document.querySelectorAll('.nvhc-fact strong')].map((e) => e.textContent).join('/'))) === '20/5/7/1977', `${vp}: count-up ends on the real figures (20/5/7/1977)`);

	// 2. Keyboard focus inside a not-yet-revealed block shows it immediately (no fade to wait for).
	await page.goto(BASE + '/locations/', { waitUntil: 'networkidle' });
	const focus = await page.evaluate(() => { const a = document.querySelector('[data-reveal]:not(.is-in) a'); if (!a) return null; a.focus(); return getComputedStyle(a.closest('[data-reveal]')).opacity; });
	ok(focus === '1', `${vp}: focusing a link in an unrevealed block shows it at full opacity at once (${focus})`);
	await settle(page);
	ok(await page.evaluate(() => document.querySelector('.nvhc-map')?.classList.contains('pins-in') && [...document.querySelectorAll('.nvhc-pin')].every((p) => getComputedStyle(p).opacity === '1')), `${vp}: map pins have all popped in`);

	if (vp === 'desktop') {
		// 3. Smart sticky header: tucks on scroll down, returns on scroll up, stays while focus is inside it.
		await page.goto(BASE + '/', { waitUntil: 'networkidle' });
		ok((await page.evaluate(() => getComputedStyle(document.getElementById('masthead')).position)) === 'sticky', `${vp}: header is sticky`);
		await scrollThrough(page, 1400); await settle(page, 500);
		ok(await page.evaluate(() => document.getElementById('masthead').classList.contains('is-tucked')), `${vp}: header tucks away when scrolling down`);
		await page.mouse.wheel(0, -300); await settle(page, 500);
		ok(await page.evaluate(() => !document.getElementById('masthead').classList.contains('is-tucked')), `${vp}: header returns when scrolling up`);
		await page.evaluate(() => document.querySelector('#masthead .nvhc-btn--primary').focus());
		await scrollThrough(page, 600); await settle(page, 400);
		ok(await page.evaluate(() => !document.getElementById('masthead').classList.contains('is-tucked')), `${vp}: header stays visible while keyboard focus is inside it`);

		// 4. In-page anchor: smooth scroll, focus moves to the target, URL hash updated; skip link untouched.
		await page.goto(BASE + '/locations/', { waitUntil: 'networkidle' });
		await page.evaluate(() => { const a = document.createElement('a'); a.href = '#results'; a.id = 'tmp-anchor'; a.textContent = 'x'; document.querySelector('main').prepend(a); });
		await page.click('#tmp-anchor'); await settle(page, 1200);
		ok(await page.evaluate(() => location.hash === '#results' && document.activeElement.id === 'results' && document.getElementById('results').getBoundingClientRect().top < 400), `${vp}: anchor link scrolls to its target and moves focus there`);
	}
	ok(errs.length === 0, `${vp}: no JS errors (${errs.slice(0, 2).join(' | ')})`);
	await ctx.close();
}

// 5. Reduced motion and no JavaScript: nothing is ever hidden.
for (const [name, opts] of [['reduced motion', { reducedMotion: 'reduce' }], ['no JavaScript', { javaScriptEnabled: false }]]) {
	const page = await (await browser.newContext({ viewport: { width: 1280, height: 900 }, ...opts })).newPage();
	await page.goto(BASE + '/', { waitUntil: 'networkidle' });
	const r = await page.evaluate(() => ({ motion: document.documentElement.classList.contains('nvhc-motion'), hidden: document.querySelectorAll('[data-reveal]').length }));
	ok(!r.motion && r.hidden === 0, `${name}: no motion class and nothing marked to reveal`);
	await page.context().close();
}

await browser.close();
console.log(fails ? `${fails} FAILURE(S)` : 'ALL MOTION CHECKS PASSED');
process.exit(fails ? 1 : 0);
