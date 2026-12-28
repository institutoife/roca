(function () {
    'use strict';

    if (window.RocaSession) return;

    var script = document.currentScript;
    var tokenUrl = new URL('../session/csrf-token', script.src);
    var refreshPending = null;
    var pendingForms = new WeakSet();
    var readyForms = new WeakSet();
    var nativeSubmit = HTMLFormElement.prototype.submit;

    function showError() {
        var notice = document.getElementById('session-notice');
        if (!notice) {
            notice = document.createElement('div');
            notice.id = 'session-notice';
            notice.className = 'alert alert-warning';
            notice.setAttribute('role', 'alert');
            notice.style.cssText = 'position:fixed;top:16px;left:5%;right:5%;z-index:10000;padding:16px;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;border-radius:6px';
            document.body.appendChild(notice);
        }
        notice.textContent = 'No se pudo actualizar la sesión. Revise su conexión y vuelva a enviar. Sus datos siguen en el formulario.';
    }

    function refresh() {
        if (!refreshPending) {
            refreshPending = fetch(tokenUrl.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: AbortSignal.timeout(15000)
            }).then(function (response) {
                if (!response.ok) throw new Error('No se pudo actualizar la sesión.');
                return response.json();
            }).then(function (data) {
                if (typeof data.token !== 'string' || !data.token) throw new Error('Sesión inválida.');
                document.querySelectorAll('input[name="_token"]').forEach(function (input) {
                    if (!input.form || new URL(input.form.action, location.href).origin === location.origin) {
                        input.value = data.token;
                    }
                });
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.content = data.token;
                var notice = document.getElementById('session-notice');
                if (notice) notice.remove();
                return data.token;
            }).catch(function (error) {
                showError();
                throw error;
            }).finally(function () {
                refreshPending = null;
            });
        }
        return refreshPending;
    }

    function needsToken(form, submitter) {
        var action = (submitter && submitter.getAttribute('formaction')) || form.action;
        var method = (submitter && submitter.getAttribute('formmethod')) || form.method;
        return !/^(get|dialog)$/i.test(method) && new URL(action, location.href).origin === location.origin;
    }

    function updateForm(form, token) {
        var input = form.querySelector('input[name="_token"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_token';
            form.appendChild(input);
        }
        input.value = token;
    }

    // Formularios normales: conservar validación, botón pulsado y archivos elegidos.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || !needsToken(form, event.submitter)) return;
        if (readyForms.has(form)) {
            readyForms.delete(form);
            return;
        }
        event.preventDefault();
        if (pendingForms.has(form)) return;
        pendingForms.add(form);
        var submitter = event.submitter;
        refresh().then(function (token) {
            updateForm(form, token);
            readyForms.add(form);
            try {
                form.requestSubmit(submitter && submitter.isConnected ? submitter : undefined);
            } finally {
                readyForms.delete(form);
            }
        }).catch(function () {
            // El aviso ya se mostró; el usuario puede volver a enviar.
        }).finally(function () {
            pendingForms.delete(form);
        });
    });

    // AdminLTE y el menú público envían el cierre de sesión con form.submit().
    HTMLFormElement.prototype.submit = function () {
        var form = this;
        if (!needsToken(form)) return nativeSubmit.call(form);
        if (pendingForms.has(form)) return;
        pendingForms.add(form);
        refresh().then(function (token) {
            updateForm(form, token);
            nativeSubmit.call(form);
        }).catch(function () {
            // Mantener la página y los datos cuando no haya conexión.
        }).finally(function () {
            pendingForms.delete(form);
        });
    };

    window.RocaSession = { refresh: refresh };
    window.addEventListener('pageshow', function () {
        if (document.querySelector('input[name="_token"]')) refresh().catch(function () {});
    });
})();
