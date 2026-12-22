/**
 * Puente entre un paquete SCORM y la plataforma. Ofrece las dos versiones del estándar que se aceptan al subir la lección:
 *   window.API           → SCORM 1.2        (LMSInitialize, LMSSetValue…)
 *   window.API_1484_11   → SCORM 2004       (Initialize, SetValue…)
 * Ambas comparten una sola sesión por lección. El avance se guarda en /scorm/progress/{id}; cuando el servidor confirma que la lección quedó
 * terminada se emite «scorm-finished» con su id.
 */
(function (w) {
    'use strict';
    var DONE = ['passed', 'completed'];

    function sesion(op) {
        var s = { status: 'not attempted', touched: false, completion: 'unknown', success: 'unknown', raw: '', suspend: '', place: '', time: '', extra: {}, open: false, error: '0', announced: false };
        var url = (op.base || '').replace(/\/$/, '') + '/scorm/progress/' + op.id;

        function load() {
            s.open = true;
            if (op.preview) return;   // vista previa: responde al paquete, pero no lee ni guarda nada
            var x = new XMLHttpRequest();
            try {
                x.open('GET', url, false);   // síncrono: el paquete pregunta por su estado en cuanto se inicia
                x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                x.setRequestHeader('Accept', 'application/json');
                x.send();
                var r = x.status === 200 ? JSON.parse(x.responseText) : null;
                if (r && r.success && r.cmi) {
                    s.status = r.cmi.core.lesson_status || 'incomplete';
                    s.raw = r.cmi.core.score.raw === null || r.cmi.core.score.raw === undefined ? '' : String(r.cmi.core.score.raw);
                    s.suspend = r.cmi.suspend_data || '';
                    s.place = r.cmi.core.lesson_location || '';
                    s.success = s.status === 'passed' || s.status === 'failed' ? s.status : 'unknown';
                    s.completion = DONE.indexOf(s.status) >= 0 || s.status === 'failed' ? 'completed' : 'incomplete';
                }
            } catch (e) { /* sin conexión: la lección se puede ver igual */ }
        }

        /** El estado único que se guarda: en 2004 aprobar o reprobar pesa más que haber llegado al final. */
        function from2004() {
            s.status = s.success === 'passed' || s.success === 'failed' ? s.success : (s.completion === 'unknown' ? 'incomplete' : s.completion);
        }

        function save(leaving) {
            if (op.preview) return;
            var body = JSON.stringify({ cmi: { core: { lesson_status: s.status, score: { raw: s.raw }, session_time: s.time, lesson_location: s.place }, suspend_data: s.suspend } });
            var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': op.csrf, 'X-Requested-With': 'XMLHttpRequest' };
            // keepalive: el último guardado sale aunque se cierre la pestaña (el navegador lo limita a 64 KB)
            w.fetch(url, { method: 'POST', headers: headers, body: body, credentials: 'same-origin', keepalive: !!leaving && body.length < 60000 })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (r) {
                    if (!r || !r.completed || s.announced) return;
                    s.announced = true;
                    w.dispatchEvent(new CustomEvent('scorm-finished', { detail: { id: op.id, status: s.status, score: s.raw } }));
                }).catch(function () {});
        }

        return {
            init: function () { if (!s.open) load(); s.error = '0'; return 'true'; },
            commit: function () { if (!s.open) { s.error = '301'; return 'false'; } save(false); return 'true'; },
            finish: function () {
                if (!s.open) { s.error = '301'; return 'false'; }
                if (!s.touched && s.status === 'not attempted') s.status = 'completed';   // el estándar: si el paquete nunca dijo su estado, terminarlo cuenta
                save(true); s.open = false;
                return 'true';
            },
            get: function (k) {
                if (!s.open) { s.error = '301'; return ''; }
                s.error = '0';
                switch (k) {
                    case 'cmi.core.lesson_status': return s.status;
                    case 'cmi.completion_status': return s.completion;
                    case 'cmi.success_status': return s.success;
                    case 'cmi.core.score.raw': case 'cmi.score.raw': return s.raw;
                    case 'cmi.score.scaled': return s.raw === '' ? '' : String(Number(s.raw) / 100);
                    case 'cmi.suspend_data': return s.suspend;
                    case 'cmi.core.lesson_location': case 'cmi.location': return s.place;
                    case 'cmi.core.student_name': case 'cmi.learner_name': return op.name || '';
                    case 'cmi.core.student_id': case 'cmi.learner_id': return op.user || '';
                    case 'cmi.core.entry': case 'cmi.entry': return s.suspend || s.place ? 'resume' : 'ab-initio';
                    case 'cmi.core.credit': case 'cmi.credit': return 'credit';
                    case 'cmi.core.lesson_mode': case 'cmi.mode': return 'normal';
                    case 'cmi.core.score.min': case 'cmi.score.min': return s.extra[k] || '0';
                    case 'cmi.core.score.max': case 'cmi.score.max': return s.extra[k] || '100';
                    case 'cmi.core._children': return 'student_id,student_name,lesson_location,credit,lesson_status,entry,score,total_time,lesson_mode,exit,session_time';
                    case 'cmi.core.score._children': case 'cmi.score._children': return 'raw,min,max,scaled';
                }
                if (/\._count$/.test(k)) {
                    var n = 0, raiz = k.slice(0, -6);
                    for (var q in s.extra) if (q.indexOf(raiz) === 0) { var m = parseInt(q.slice(raiz.length), 10); if (m >= n) n = m + 1; }
                    return String(n);
                }
                return s.extra[k] === undefined ? '' : s.extra[k];
            },
            set: function (k, v) {
                if (!s.open) { s.error = '301'; return 'false'; }
                s.error = '0'; v = v === null || v === undefined ? '' : String(v);
                switch (k) {
                    case 'cmi.core.lesson_status': s.status = v; s.touched = true; break;
                    case 'cmi.completion_status': s.completion = v; s.touched = true; from2004(); break;
                    case 'cmi.success_status': s.success = v; s.touched = true; from2004(); break;
                    case 'cmi.core.score.raw': case 'cmi.score.raw': s.raw = v; break;
                    case 'cmi.score.scaled': if (s.extra['cmi.score.raw'] === undefined && v !== '' && !isNaN(v)) s.raw = String(Math.round(Number(v) * 100)); break;
                    case 'cmi.core.session_time': case 'cmi.session_time': s.time = v; break;
                    case 'cmi.suspend_data': s.suspend = v; break;
                    case 'cmi.core.lesson_location': case 'cmi.location': s.place = v; break;
                }
                if (k === 'cmi.score.raw') s.extra[k] = v;
                else if (!/^cmi\.(core\.(lesson_status|score\.raw|session_time|lesson_location)|location|completion_status|success_status|suspend_data|session_time)$/.test(k)) s.extra[k] = v;
                return 'true';
            },
            error: function () { return s.error; },
        };
    }

    var texto = function (c) { return String(c) === '301' ? 'Not initialized' : 'No error'; };

    w.HorizontiaScorm = {
        /** Prepara las dos API para una lección. Hay que llamarlo antes de cargar el paquete en su marco. Con `preview` no se guarda avance. */
        open: function (op) {
            var s = sesion(op);
            w.API = {
                LMSInitialize: s.init, LMSFinish: s.finish, LMSCommit: s.commit, LMSGetValue: s.get, LMSSetValue: s.set,
                LMSGetLastError: s.error, LMSGetErrorString: texto, LMSGetDiagnostic: texto,
            };
            w.API_1484_11 = {
                Initialize: s.init, Terminate: s.finish, Commit: s.commit, GetValue: s.get, SetValue: s.set,
                GetLastError: s.error, GetErrorString: texto, GetDiagnostic: texto,
            };
        },
    };
})(window);
