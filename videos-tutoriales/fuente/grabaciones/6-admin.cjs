// Graba la aprobación desde administración. No pulsa «Aprobar» (mandaría correos): el estado se cambia aparte y se graba la lista antes y después.
const { correr } = require('../grabador.cjs'); const { execFileSync } = require('child_process');
const pon = (s) => execFileSync('docker', ['exec', '-u', 'sail', 'horizontia-laravel.test-1', 'php', 'artisan', 'tinker', '--execute', `DB::table('courses_courses')->where('title','Astronomía para principiantes')->update(['status'=>Modules\\Courses\\Models\\Course::STATUSES['${s}']]);`]);
correr({ quien: 'admin' }, async (g) => {
    const p = g.page; const fila = p.locator('tr').filter({ hasText: 'Astronomía para principiantes' }).first(); g.empezar('admin');
    const pz = () => ({ fila, aprobar: fila.locator('.hz-chipbtn--ok'), estado: fila.locator('td').filter({ has: p.locator('[class*=badge]') }).first(), acciones: fila.locator('.hz-acts') });
    try { pon('under_review'); await g.ir('/admin/cursos', 'table'); await g.estado('revision', pz(), { max: 1000 }); } finally { pon('active'); }
    await g.ir('/admin/cursos', 'table'); await g.estado('activo', pz(), { max: 1000 }); g.guarda();
});
