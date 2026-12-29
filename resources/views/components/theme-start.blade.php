<meta name="theme-color" content="#0c2f7e">
<script nonce="{{ Vite::cspNonce() }}">
    // Runs before the first paint, so a dark-mode visitor never sees a white flash.
    (() => {
        document.documentElement.classList.add('js');
        let theme = null;
        try { theme = localStorage.getItem('theme'); } catch {}
        document.documentElement.dataset.theme = theme ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    })();
</script>
