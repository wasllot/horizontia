// Graba el certificado del alumno. La dirección local se cambia por la del sitio: es lo que se imprime en producción.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs'); const { execFileSync } = require('child_process');
const codigo = execFileSync('docker', ['exec', '-u', 'sail', 'horizontia-laravel.test-1', 'php', 'artisan', 'tinker', '--execute', `$q=DB::table('course_certificates')->where('course_id',(int)'${fs.readFileSync(path.join(__dirname, '../.curso'), 'utf8').trim()}')->where('user_id',App\\Models\\User::where('email','alumno.pagado@horizontia.test')->value('id')); $q->update(['content_seconds'=>1260]); echo 'C='.$q->value('code');`]).toString().match(/C=(\S+)/)[1];
correr({ quien: 'alumno', alto: 860 }, async (g) => {
    const p = g.page; g.empezar('certificado'); await g.ir(`/certificado/${codigo}`, 'body');
    await p.evaluate(() => { const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); while (w.nextNode()) w.currentNode.nodeValue = w.currentNode.nodeValue.replace(/localhost:8000/g, 'horizontia.com'); });
    await g.estado('hoja', { nombre: p.getByText('Andrés Pagado').first(), acciones: p.getByText('Imprimir o guardar en PDF').first() }, { max: 960 }); g.guarda();
});
