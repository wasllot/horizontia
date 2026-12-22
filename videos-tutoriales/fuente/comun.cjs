// La sesión de la grabación: la web LOCAL de Horizontia con las cuentas de demostración (nunca producción).
const path = require('path'); const fs = require('fs');
const RAIZ = path.resolve(__dirname, '../..');
const { chromium } = require(path.join(RAIZ, 'tests/e2e-stagehand/node_modules/playwright-core'));
const BASE = 'http://localhost:8000';
const SESIONES = process.env.SESIONES || path.join(__dirname, '.sesiones');
const CUENTAS = { admin: ['qa-admin@horizontia.test', 'Password123!'], tutor: ['instructora@horizontia.test', 'Password123!'], alumno: ['alumno.pagado@horizontia.test', 'Password123!'] };

async function abrir({ quien = 'tutor', width = 1440, height = 900, dpr = 2 } = {}) {
    fs.mkdirSync(SESIONES, { recursive: true });
    const f = path.join(SESIONES, `${quien}.json`), hay = fs.existsSync(f);
    const browser = await chromium.launch({ executablePath: process.env.HOME + '/.cache/ms-playwright/chromium-1228/chrome-linux64/chrome', args: ['--no-sandbox', '--force-color-profile=srgb'] });
    const ctx = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dpr, locale: 'es-MX', timezoneId: 'America/Mexico_City', reducedMotion: 'reduce', storageState: hay ? f : undefined });
    ctx.setDefaultTimeout(20000); ctx.setDefaultNavigationTimeout(90000);
    const page = await ctx.newPage(); const errores = [];
    page.on('pageerror', (e) => errores.push(String(e).slice(0, 200)));
    const entrar = async () => {
        await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
        await page.fill('#username', CUENTAS[quien][0]); await page.fill('#password', CUENTAS[quien][1]); await page.waitForTimeout(600);
        await page.click('form.am-login-form button'); await page.waitForURL((u) => !/login|iniciar/.test(u.pathname));
        await ctx.storageState({ path: f });
    };
    if (!hay && CUENTAS[quien]) await entrar();   // 'visita': sin cuenta
    return { browser, ctx, page, errores, entrar };
}
module.exports = { abrir, BASE, RAIZ };
