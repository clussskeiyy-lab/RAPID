/* beranda-slider.js */
/* Karusel beranda saja; animasi masuk tidak diubah. */
(() => {
    const root = document.querySelector('[data-showcase]');
    if (!root) return;
    const track = root.querySelector('[data-track]');
    const slides = [...root.querySelectorAll('[data-slide]')];
    const dots = [...root.querySelectorAll('[data-index]')];
    const controls = root.querySelector('[data-controls]');
    const pause = root.querySelector('[data-pause]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let current = -1, timer, manualPause = false, hovering = false, focused = false, onScreen = true;
    let session = null;
    let apiPromise;
    function youtubeAPI() {
        if (window.YT?.Player) return Promise.resolve(window.YT);
        if (!apiPromise) apiPromise = new Promise((resolve, reject) => {
            const previous = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = () => { resolve(window.YT); if (typeof previous === 'function') previous(); };
            const script = document.createElement('script');
            script.src = 'https://www.youtube.com/iframe_api';
            script.onerror = reject;
            document.head.appendChild(script);
        });
        return apiPromise;
    }
    const updatePause = () => {
        pause.hidden = reduced.matches;
        pause.setAttribute('aria-label', manualPause ? 'Lanjutkan pergantian otomatis' : 'Jeda pergantian otomatis');
        pause.title = pause.getAttribute('aria-label');
        pause.querySelector('path').setAttribute('d', manualPause ? 'M8 5v14l11-7z' : 'M8 5h3v14H8zm5 0h3v14h-3z');
    };
    const visible = () => onScreen && !document.hidden;
    function schedule() {
        clearTimeout(timer);
        if (manualPause || hovering || focused || !visible() || reduced.matches) return;
        // Jangan memotong video yang sedang berjalan atau dijeda pengguna.
        if (session && ['playing', 'paused'].includes(session.state)) return;
        const delay = session && ['loading', 'buffering'].includes(session.state) ? 18000 : 6000;
        timer = setTimeout(() => show((current + 1) % slides.length), delay);
    }
    function closeVideo() {
        const old = session;
        session = null;
        if (!old) return;
        try { old.player?.destroy(); } catch (_) {}
        old.frame.replaceChildren();
    }
    function openVideo(frame) {
        const ids = frame.dataset.videoIds.split(',').filter(id => /^[A-Za-z0-9_-]{11}$/.test(id));
        if (!ids.length) return;
        const active = { frame, ids, index: 0, state: 'loading', player: null, resume: false };
        session = active;
        const iframe = document.createElement('iframe');
        const params = new URLSearchParams({autoplay: reduced.matches || !visible() ? '0' : '1', mute: '1', playsinline: '1', controls: '1', rel: '0', enablejsapi: '1'});
        if (/^https?:$/.test(location.protocol)) params.set('origin', location.origin);
        iframe.src = `https://www.youtube-nocookie.com/embed/${ids[0]}?${params}`;
        iframe.title = frame.dataset.videoTitle;
        iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        iframe.allowFullscreen = true;
        frame.appendChild(iframe);
        function nextVideo(player) {
            if (session !== active) return;
            if (++active.index < ids.length) {
                active.state = 'loading';
                player.loadVideoById(ids[active.index]);
            } else {
                active.state = 'ended';
                // Selesai semua video, lanjut ke slide berikutnya jika karusel aktif.
            }
            schedule();
        }
        youtubeAPI().then(YT => {
            if (session !== active) return;
            active.player = new YT.Player(iframe, {events: {
                onReady: ({target}) => {
                    if (session !== active) return;
                    if (!reduced.matches && visible()) { target.mute(); target.playVideo(); }
                    else if (!visible()) { active.resume = !reduced.matches; target.pauseVideo(); }
                    schedule();
                },
                onStateChange: ({data, target}) => {
                    if (session !== active) return;
                    if (data === 0) { nextVideo(target); return; }
                    if (data === 1) active.state = 'playing';
                    else if (data === 2) active.state = 'paused';
                    else if (data === 3) active.state = 'buffering';
                    else active.state = 'loading';
                    schedule();
                },
                onError: ({target}) => nextVideo(target),
                onAutoplayBlocked: () => { if (session === active) { active.state = 'loading'; schedule(); } }
            }});
        }).catch(() => { if (session === active) schedule(); });
    }
    function show(index) {
        if (index === current) { schedule(); return; }
        closeVideo();
        current = index;
        track.style.transform = `translateX(-${index * 100}%)`;
        slides.forEach((slide, i) => {
            slide.inert = i !== index;
            slide.setAttribute('aria-hidden', String(i !== index));
        });
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
        const frame = slides[index].querySelector('[data-video-frame]');
        if (frame) openVideo(frame);
        schedule();
    }
    function visibilityChanged() {
        if (session?.player) {
            if (!visible() && session.state === 'playing') {
                session.resume = true;
                session.player.pauseVideo?.();
            } else if (visible() && session.resume) {
                session.resume = false;
                session.player.playVideo?.();
            }
        }
        schedule();
    }
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
    pause.addEventListener('click', () => { manualPause = !manualPause; updatePause(); schedule(); });
    root.addEventListener('mouseenter', () => { hovering = true; schedule(); });
    root.addEventListener('mouseleave', () => { hovering = false; schedule(); });
    root.addEventListener('focusin', () => { focused = true; schedule(); });
    root.addEventListener('focusout', event => { focused = root.contains(event.relatedTarget); schedule(); });
    document.addEventListener('visibilitychange', visibilityChanged);
    reduced.addEventListener('change', () => { if (reduced.matches) session?.player?.pauseVideo?.(); updatePause(); schedule(); });
    if ('IntersectionObserver' in window) new IntersectionObserver(entries => { onScreen = entries[0].isIntersecting; visibilityChanged(); }, {threshold: 0.1}).observe(root);
    root.classList.add('is-ready'); controls.hidden = false; updatePause(); show(0);
})();
;
/* kontak-operator.js */
(() => {
    const dialog = document.getElementById('kontak-operator');
    const form = document.getElementById('form-kontak-operator');
    if (!dialog || !form || typeof dialog.showModal !== 'function') return;
    const recipient = 'officialrapid11@gmail.com';
    let trigger = null;
    document.querySelectorAll('[data-contact-open]').forEach(link => {
        link.setAttribute('aria-haspopup', 'dialog');
        link.setAttribute('aria-controls', dialog.id);
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            trigger = link;
            if (!dialog.open) dialog.showModal();
            document.documentElement.classList.add('rapid-contact-active');
        });
    });
    dialog.querySelector('[data-contact-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('rapid-contact-active');
        trigger?.focus({preventScroll:true});
    });
    let outsideDown = false;
    dialog.addEventListener('pointerdown', e => { outsideDown = e.target === dialog; });
    dialog.addEventListener('click', e => { if (outsideDown && e.target === dialog) dialog.close(); outsideDown = false; });
    const message = () => {
        if (!form.reportValidity()) return null;
        const fields = new FormData(form);
        const nama = String(fields.get('nama') || '').trim();
        const sekolah = String(fields.get('sekolah') || '').trim();
        const email = String(fields.get('email') || '').trim();
        const topik = String(fields.get('topik') || '').trim();
        const pesan = String(fields.get('pesan') || '').trim();
        if (!nama || !pesan) {
            const input = form.elements[!nama ? 'nama' : 'pesan'];
            input.setCustomValidity('Mohon isi kolom ini.');
            input.reportValidity();
            return null;
        }
        return {subject: `[RAPID] ${topik}`, body: `Halo Tim RAPID,\n\n${pesan}\n\nNama: ${nama}\nEmail: ${email || "-"}\nSekolah: ${sekolah || '-'}\nKeperluan: ${topik}`};
    };
    form.addEventListener('input', event => event.target.setCustomValidity?.(''));
    form.addEventListener('submit', event => {
        event.preventDefault();
        const draft = message();
        if (!draft) return;
        const url = new URL('https://mail.google.com/mail/');
        url.search = new URLSearchParams({view:'cm', fs:'1', to:recipient, su:draft.subject, body:draft.body}).toString();
        window.open(url.toString(), '_blank', 'noopener,noreferrer');
    });
    form.querySelector('[data-contact-mailto]').addEventListener('click', () => {
        const draft = message();
        if (draft) location.href = `mailto:${recipient}?subject=${encodeURIComponent(draft.subject)}&body=${encodeURIComponent(draft.body)}`;
    });
})();
