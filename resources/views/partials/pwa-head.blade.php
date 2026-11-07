<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#2563eb">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="ClassSync">
<link rel="icon" type="image/png" href="{{ asset('images/classsync-logo.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/classsync-logo.png') }}">

<script>
    let deferredInstallPrompt = null;

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredInstallPrompt = event;
    });

    window.addEventListener('appinstalled', function () {
        deferredInstallPrompt = null;
    });

    document.addEventListener('click', function (event) {
        const installButton = event.target instanceof Element
            ? event.target.closest('[data-pwa-install]')
            : null;

        if (!installButton) {
            return;
        }

        if (window.matchMedia('(display-mode: standalone)').matches) {
            return;
        }

        if (!deferredInstallPrompt) {
            alert('Gunakan menu browser dan pilih "Tambahkan ke halaman utama" untuk memasang ClassSync.');
            return;
        }

        deferredInstallPrompt.prompt();
        deferredInstallPrompt.userChoice.finally(function () {
            deferredInstallPrompt = null;
        });
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}', { scope: '/' })
                .catch(function (error) {
                    console.error('ClassSync service worker registration failed:', error);
                });
        });
    }
</script>
