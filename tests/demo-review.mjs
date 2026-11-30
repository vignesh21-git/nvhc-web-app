// Final demo review: every public URL at desktop + mobile. Checks HTTP status, console/page errors,
// failed sub-requests, broken images, horizontal overflow, H1 count, empty/dead links, duplicate IDs,
// missing in-page anchor targets, and all internal links. Full-page screenshots for visual review.
// Run: scripts/list-demo-urls.sh && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs [urls-file]
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://localhost:8080';
const OUT = 'tests/artifacts/review';
fs.rmSync(OUT, { recursive: true, force: true });
fs.mkdirSync(OUT, { recursive: true });
const urls = fs.readFileSync(process.argv[2] || 'tests/demo-urls.txt', 'utf8').split('\n').map((s) => s.trim()).filter(Boolean);
const problems = [];
const links = new Set();
const browser = await chromium.launch();

for (const [vp, width, height] of [['desktop', 1280, 900], ['mobile', 390, 844]]) {
	const ctx = await browser.newContext({ viewport: { width, height } });
	const page = await ctx.newPage();
	let errs = [];
	let failed = [];
	page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text()); });
	page.on('pageerror', (e) => errs.push(String(e)));
	page.on('response', (r) => { if (r.status() >= 400 && r.request().resourceType() !== 'document') failed.push(`${r.status()} ${r.url()}`); });
	for (const u of urls) {
		errs = []; failed = [];
		const res = await page.goto(BASE + u, { waitUntil: 'networkidle' });
		const status = res.status();
		const expect404 = u.includes('no-such-page');
		if (status !== (expect404 ? 404 : 200)) problems.push(`${vp} ${u}: HTTP ${status}`);
		const realErrs = errs.filter((e) => !(expect404 && /status of 404/.test(e)));
		if (realErrs.length) problems.push(`${vp} ${u}: console: ${realErrs.slice(0, 2).join(' | ')}`);
		if (failed.length) problems.push(`${vp} ${u}: failed requests: ${failed.slice(0, 3).join(' | ')}`);
		const d = await page.evaluate(() => {
			const W = document.documentElement.clientWidth;
			const ids = [...document.querySelectorAll('[id]')].map((e) => e.id).filter(Boolean);
			const dupIds = [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))];
			const anchors = [...document.querySelectorAll('a[href^="#"]')].map((a) => a.getAttribute('href')).filter((h) => h.length > 1 && !document.getElementById(h.slice(1)));
			const empty = [...document.querySelectorAll('a')].filter((a) => a.offsetParent && (!a.getAttribute('href') || a.getAttribute('href') === '#') && !a.closest('.nvhc-nav')).map((a) => a.textContent.trim().slice(0, 30));
			const noName = [...document.querySelectorAll('a, button')].filter((e) => e.offsetParent && !(e.textContent.trim() || e.getAttribute('aria-label') || e.querySelector('img[alt]'))).length;
			const imgs = [...document.images].filter((i) => !i.complete || i.naturalWidth === 0).map((i) => i.src);
			return {
				overflow: document.documentElement.scrollWidth - W,
				h1: document.querySelectorAll('h1').length,
				dupIds, anchors: [...new Set(anchors)], empty, noName, imgs,
				links: [...document.querySelectorAll('a[href]')].map((a) => (typeof a.href === 'string' ? a.href : new URL(a.href.baseVal, location.href).href)).filter((h) => h.startsWith(location.origin)),
				title: document.title,
			};
		});
		if (d.overflow > 1) problems.push(`${vp} ${u}: horizontal overflow ${d.overflow}px`);
		if (d.h1 !== 1) problems.push(`${vp} ${u}: ${d.h1} <h1> elements`);
		if (d.dupIds.length) problems.push(`${vp} ${u}: duplicate ids ${d.dupIds.join(',')}`);
		if (d.anchors.length) problems.push(`${vp} ${u}: in-page links to missing targets ${d.anchors.join(',')}`);
		if (d.empty.length) problems.push(`${vp} ${u}: empty/# links: ${d.empty.join(' | ')}`);
		if (d.noName) problems.push(`${vp} ${u}: ${d.noName} visible links/buttons without an accessible name`);
		if (d.imgs.length) problems.push(`${vp} ${u}: broken images ${d.imgs.join(',')}`);
		if (!d.title || /^\s*$/.test(d.title)) problems.push(`${vp} ${u}: empty <title>`);
		d.links.map((l) => l.split('#')[0]).filter((l) => l !== BASE + u && l !== page.url()).forEach((l) => links.add(l)); // skip same-page anchors (e.g. skip link)
		const name = (u === '/' ? 'home' : u.replace(/[/?=&%]+/g, '-').replace(/^-|-$/g, '')) + `-${vp}.png`;
		await page.screenshot({ path: `${OUT}/${name}`, fullPage: true });
	}
	await ctx.close();
}

// Every internal link found (excluding admin/login), HEAD-equivalent GET.
const req = (await browser.newContext()).request;
for (const l of links) {
	if (/\/wp-(admin|login)/.test(l)) continue;
	const r = await req.get(l, { maxRedirects: 5 });
	if (r.status() >= 400) problems.push(`broken internal link: ${r.status()} ${l}`);
}
await browser.close();
console.log(`Reviewed ${urls.length} URLs x 2 viewports; ${links.size} unique internal links checked.`);
console.log(problems.length ? `${problems.length} PROBLEM(S):\n  ` + problems.join('\n  ') : 'NO PROBLEMS FOUND');
fs.writeFileSync(`${OUT}/problems.txt`, problems.join('\n') + '\n');
process.exit(problems.length ? 1 : 0);
