// Graba la creación del curso: la lista, los datos básicos, la portada y el precio. Deja el curso creado (su id queda en .curso).
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs');
const MATERIAL = path.join(__dirname, '../../material');
correr({ quien: 'tutor' }, async (g) => {
    const p = g.page, sel = (n) => p.locator(`select.am-select2[data-wiremodel="${n}"] + .select2`);
    const elige = async (n, texto) => { await sel(n).click(); await p.locator('.select2-results__option', { hasText: texto }).first().click(); await g.quieta(500); };
    g.empezar('lista'); await g.ir('/gestionar-cursos', '.am-main, main');
    await g.estado('lista', { crear: p.getByText('Crear curso').first(), menu: p.locator('a', { hasText: 'Mis cursos' }).first() }); g.guarda();

    g.empezar('datos'); await g.ir('/crear-curso', '#course-title'); await p.waitForTimeout(1500);
    const campo = (id) => p.locator(id).locator('xpath=ancestor::div[contains(@class,"form-group")][1]');
    const piezas = () => ({ pasos: '.cr-stepper', modalidad: '.cr-choice', enlinea: p.locator('.cr-choice__opt').nth(0), titulo: campo('#course-title'), entradaTitulo: '#course-title', subtitulo: campo('#course-subtitle'), entradaSub: '#course-subtitle', descripcion: p.locator('.am-editor-wrapper'), editable: '.note-editable', clasificacion: p.locator('.cr-sidecard').nth(0), etiquetas: p.locator('.cr-sidecard').nth(1), categoria: sel('category_id'), sub: sel('sub_category_id'), tipo: sel('type'), nivel: sel('level'), idioma: sel('language_id'), objetivos: p.locator('[wire\\:sortable="updateLearningObjectivePosition"]'), mas: p.locator('[wire\\:click="addLearningObjective"]'), guardar: p.locator('.am-themeform_footer button').first() });
    // Los tres objetivos ya abiertos: la página no cambia de alto a media grabación
    for (let i = 0; i < 2; i++) { await p.locator('[wire\\:click="addLearningObjective"]').click(); await g.quieta(); }
    await g.estado('vacio', piezas());
    await g.teclear('titulo', '#course-title', 'Astronomía para principiantes', '#course-title');
    await g.teclear('subtitulo', '#course-subtitle', 'Aprende a leer el cielo nocturno', '#course-subtitle');
    await g.teclear('descripcion', '.note-editable', 'Planetas, estrellas y constelaciones, explicados desde cero.', '.am-editor-wrapper');
    await g.quieta(); await g.estado('escrito', piezas());
    await sel('category_id').click(); await p.waitForTimeout(400); await p.locator('.select2-results__option', { hasText: 'Ciencias y artes' }).scrollIntoViewIfNeeded(); await p.locator('.select2-results__option', { hasText: 'Ciencias y artes' }).hover(); await p.waitForTimeout(200);
    await g.estado('categorias', { ...piezas(), opcion: p.locator('.select2-results__option', { hasText: 'Ciencias y artes' }).first(), lista: '.select2-dropdown' }, { raton: true });
    await p.locator('.select2-results__option', { hasText: 'Ciencias y artes' }).first().click(); await g.quieta(700); await g.estado('categoria', piezas());
    await elige('sub_category_id', 'General'); await elige('type', 'Video').catch(async () => { console.log(await p.locator('.select2-results__option').allTextContents()); throw new Error('tipo'); });
    await elige('level', 'Principiante').catch(async () => { console.log(await p.locator('.select2-results__option').allTextContents()); throw new Error('nivel'); });
    await sel('language_id').click(); await p.locator('.select2-search__field').last().fill('Españ'); await p.locator('.select2-results__option', { hasText: 'Español' }).first().click(); await g.quieta(500);
    await g.estado('clasificado', piezas());
    const ob = ['Ubicar planetas y constelaciones', 'Usar un mapa del cielo', 'Elegir tu primer telescopio'];
    for (let i = 0; i < 3; i++) { await p.locator(`[wire\\:model\\.live="learning_objectives.${i}"]`).fill(ob[i]); await g.quieta(400); }
    await g.estado('objetivos', piezas()); g.guarda();
    await p.locator('.am-themeform_footer button').first().click(); await p.waitForURL(/editar\/media/, { timeout: 60000 }); await g.quieta(900);
    const id = p.url().match(/(\d+)\/?$/)[1]; fs.writeFileSync(path.join(__dirname, '../.curso'), id); console.log('curso', id, p.url());

    g.empezar('medios'); await g.alto(810);
    const pm = () => ({ pasos: '.cr-stepper', zona: p.locator('label[for="at_upload_thumbnail"]').first(), portada: p.locator('.cr-media-card').nth(0), promo: p.locator('.cr-media-card').nth(1), video: p.locator('label[for="at_upload_video"]').first(), enlace: '#promo-video-url', guardar: p.locator('button[wire\\:click="store"]') });
    await g.estado('vacio', pm()); await p.setInputFiles('#at_upload_thumbnail', path.join(MATERIAL, 'portada-astronomia.jpg')); await g.quieta(1500); await p.waitForTimeout(1200);
    await g.estado('lista', pm()); g.guarda();
    await p.locator('button[wire\\:click="store"]').click(); await p.waitForURL(/editar\/pricing/); await g.quieta(900);

    g.empezar('precio'); await g.alto(810);
    const pp = () => ({ pasos: '.cr-stepper', pago: p.locator('.cr-mode-card').nth(0), gratis: p.locator('.cr-mode-card').nth(1), precio: '#price', cajaPrecio: p.locator('#price').locator('xpath=ancestor::div[.//label or .//small or .//p][2]'), descuentos: p.locator('[wire\\:click^="updateDiscount("]').first().locator('xpath=..'), d20: p.locator('[wire\\:click="updateDiscount(20)"]'), guardar: p.locator('button[wire\\:click="savePricing"]') });
    await g.estado('vacio', pp()); await g.teclear('precio', '#price', '499', '#price'); await g.quieta(1200); await g.estado('puesto', pp());
    await p.locator('[wire\\:click="updateDiscount(20)"]').click(); await g.quieta(1000); await g.estado('descuento', pp()); g.guarda();
    await p.locator('button[wire\\:click="savePricing"]').click(); await p.waitForURL(/editar\/content/); await g.quieta(900);
});
