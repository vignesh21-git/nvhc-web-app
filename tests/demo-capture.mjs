// NVHC demo package: screenshots of the key patient journeys (desktop + mobile) and a short
// recorded walkthrough video. Output: tests/artifacts/demo/ (git-ignored).
// Run: PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-capture.mjs
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://localhost:8080';
const OUT = 'tests/artifacts/demo';
fs.rmSync(OUT, { recursive: true, force: true });
fs.mkdirSync(OUT, { recursive: true });

const shots = [
	['01-home', '/', true],
	['02-find-location-henderson', '/locations/?where=Henderson', false],
	['03-location-elko', '/locations/elko-family-medical-dental-center/', false],
	['04-find-provider-spanish-accepting', '/providers/?language%5B%5D=spanish&accepting=1', false],
	['05-provider-profile-demo-label', '/providers/avery-sample/', false],
	['06-service-dental', '/services/dental/', false],
	['07-request-appointment', '/request-an-appointment/', false],
	['08-insurance-payment', '/insurance-payment/', false],
	['09-search-dentist', '/?s=dentist', false],
	['10-empty-state', '/locations/?where=zzz', false],
	['11-espanol-entry', '/espanol/', false],
	['12-donate', '/donate/', false],
];
const browser = await chromium.launch();
for (const [vp, w, h] of [['desktop', 1280, 900], ['mobile', 390, 844]]) {
	const ctx = await browser.newContext({ viewport: { width: w, height: h } });
	const page = await ctx.newPage();
	for (const [name, url, full] of shots) {
		await page.goto(BASE + url, { waitUntil: 'networkidle' });
		await page.screenshot({ path: `${OUT}/${name}-${vp}.png`, fullPage: full });
	}
	// Mobile menu open (Donate first, keyboard-operable).
	if (vp === 'mobile') {
		await page.goto(BASE + '/', { waitUntil: 'networkidle' });
		await page.click('.nvhc-menu-toggle');
		await page.screenshot({ path: `${OUT}/13-mobile-menu-open-mobile.png` });
	} else {
		await page.goto(BASE + '/', { waitUntil: 'networkidle' });
		await page.click('.nvhc-nav__toggle:has-text("Patients")');
		await page.screenshot({ path: `${OUT}/13-dropdown-open-desktop.png` });
	}
	await ctx.close();
}

// Recorded walkthrough: find a location -> location page -> provider (demo label) -> appointment.
const vctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, recordVideo: { dir: OUT, size: { width: 1280, height: 800 } } });
const v = await vctx.newPage();
const pause = (ms) => v.waitForTimeout(ms);
await v.goto(BASE + '/', { waitUntil: 'networkidle' }); await pause(1500);
await v.click('.nvhc-tile:has-text("Find a Location")'); await v.waitForLoadState('networkidle'); await pause(800);
await v.fill('#f-where', 'Elko'); await pause(600);
await v.click('button:has-text("Show results")'); await v.waitForLoadState('networkidle'); await pause(1500);
await v.click('.nvhc-card--location h3 a'); await v.waitForLoadState('networkidle'); await pause(1500);
await v.mouse.wheel(0, 700); await pause(1500);
await v.click('.nvhc-card--provider h3 a'); await v.waitForLoadState('networkidle'); await pause(2000);
await v.click('.nvhc-panel .nvhc-btn--primary'); await v.waitForLoadState('networkidle'); await pause(2000);
await vctx.close();
const vid = fs.readdirSync(OUT).find((f) => f.endsWith('.webm'));
if (vid) fs.renameSync(`${OUT}/${vid}`, `${OUT}/walkthrough-location-to-appointment.webm`);
await browser.close();
console.log(fs.readdirSync(OUT).sort().join('\n'));
