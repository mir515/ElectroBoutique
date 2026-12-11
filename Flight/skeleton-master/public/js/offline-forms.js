(function () {
    'use strict';

    function copy(language, french, english) {
        return language === 'en' ? english : french;
    }

    function install(form) {
        var status = form.querySelector('[data-offline-status]');
        var retry = form.querySelector('[data-offline-retry]');
        var submit = form.querySelector('button[type="submit"]');
        var language = document.documentElement.lang === 'en' ? 'en' : 'fr';
        var originalSubmit = submit ? submit.textContent : '';
        var sending = false;

        if (!status || !retry || !submit || !window.fetch || !window.FormData) return;

        function announce(message, visible) {
            status.textContent = message;
            status.hidden = !visible;
        }

        function setRetry(visible) {
            retry.hidden = !visible;
            retry.disabled = visible && !navigator.onLine;
        }

        function restoreSubmit() {
            submit.disabled = false;
            submit.textContent = originalSubmit;
        }

        function send() {
            if (sending) return;
            if (!navigator.onLine) {
                announce(copy(language, 'Connexion indisponible. Vos saisies sont conservées. Réessayez lorsque la connexion sera rétablie.', 'Connection unavailable. Your entries are saved in this form. Retry when the connection is restored.'), true);
                setRetry(true);
                return;
            }

            sending = true;
            submit.disabled = true;
            submit.textContent = copy(language, 'Envoi…', 'Sending…');
            setRetry(false);
            announce(copy(language, 'Envoi du formulaire…', 'Submitting the form…'), true);

            window.fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: new FormData(form),
                credentials: 'same-origin',
                redirect: 'follow',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('http');
                }
                return response.text().then(function (html) {
                    if (response.redirected) {
                        window.location.assign(response.url);
                        return;
                    }
                    document.open();
                    document.write(html);
                    document.close();
                });
            }).catch(function () {
                sending = false;
                restoreSubmit();
                announce(copy(language, 'Envoi non confirmé. Vos saisies sont conservées. Réessayez sans fermer cette page.', 'Submission not confirmed. Your entries are still here. Retry without closing this page.'), true);
                setRetry(true);
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            send();
        });

        retry.addEventListener('click', send);

        window.addEventListener('offline', function () {
            if (sending) return;
            announce(copy(language, 'Vous êtes hors ligne. Les valeurs du formulaire restent présentes.', 'You are offline. Your form entries will stay here.'), true);
            setRetry(true);
        });

        window.addEventListener('online', function () {
            if (!retry.hidden) {
                announce(copy(language, 'Connexion rétablie. Vous pouvez réessayer.', 'Connection restored. You can retry now.'), true);
                setRetry(true);
            }
        });

        if (!navigator.onLine) {
            announce(copy(language, 'Vous êtes hors ligne. Les valeurs du formulaire restent présentes.', 'You are offline. Your form entries will stay here.'), true);
            setRetry(true);
        }
    }

    document.querySelectorAll('form[data-offline-form]').forEach(install);
}());
