(function () {
    'use strict';

    function copy(language, french, english) {
        return language === 'en' ? english : french;
    }

    var language = document.documentElement.lang === 'en' ? 'en' : 'fr';
    var connection = document.querySelector('[data-connection-status]');

    function updateConnection() {
        if (!connection) return;
        var online = navigator.onLine;
        connection.textContent = online
            ? copy(language, 'État réseau : en ligne (selon le navigateur).', 'Network status: online (according to your browser).')
            : copy(language, 'État réseau : hors ligne. Les formulaires restent disponibles, mais ne peuvent pas être envoyés.', 'Network status: offline. Forms remain available, but cannot be submitted.');
        connection.classList.toggle('is-offline', !online);
        connection.classList.toggle('is-online', online);
        connection.setAttribute('data-network-state', online ? 'online' : 'offline');
    }

    window.addEventListener('online', updateConnection);
    window.addEventListener('offline', updateConnection);
    updateConnection();

    function install(form) {
        var status = form.querySelector('[data-offline-status]');
        var retry = form.querySelector('[data-offline-retry]');
        var submit = form.querySelector('button[type="submit"]');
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
                    sending = false;
                    restoreSubmit();
                    var serverMessage = response.status >= 500
                        ? copy(language, 'Le serveur rencontre un problème. Vos saisies sont conservées ici ; réessayez plus tard.', 'The server is having a problem. Your entries are still here; try again later.')
                        : copy(language, 'La demande a été refusée par le serveur. Vos saisies sont conservées ; vérifiez les champs et réessayez.', 'The server rejected the request. Your entries are still here; check the fields and try again.');
                    announce(serverMessage, true);
                    setRetry(true);
                    return;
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
                announce(copy(language, 'La requête n’a pas pu joindre le serveur. Vos saisies sont conservées sur cette page. Vérifiez que l’action n’a pas déjà été enregistrée avant de réessayer.', 'The request could not reach the server. Your entries are still on this page. Check whether the action was already completed before retrying.'), true);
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
