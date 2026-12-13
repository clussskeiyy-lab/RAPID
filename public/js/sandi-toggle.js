(() => {
    const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.7M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4.2-.9M10 10a3 3 0 0 0 4 4"/></svg>';
    document.querySelectorAll('input[type="password"]').forEach(input => {
        const wrapper = document.createElement('span');
        wrapper.className = 'rapid-password';
        input.before(wrapper);
        wrapper.append(input);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rapid-password-toggle';
        if (input.id) button.setAttribute('aria-controls', input.id);
        wrapper.append(button);
        function tampil(visible) {
            input.type = visible ? 'text' : 'password';
            const label = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            button.setAttribute('aria-label', label);
            button.title = label;
            button.innerHTML = visible ? eyeOff : eye;
        }
        button.addEventListener('click', () => tampil(input.type === 'password'));
        input.form?.addEventListener('reset', () => tampil(false));
        input.form?.addEventListener('submit', () => tampil(false));
        window.addEventListener('pagehide', () => tampil(false));
        tampil(false);
    });
})();
