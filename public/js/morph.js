/* Progressive enhancement: real links and Laravel form work without JavaScript. */
(() => {
    const root = document.documentElement;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const getFlag = () => { try { return sessionStorage.getItem('rapid-morph'); } catch (_) { return null; } };
    const setFlag = value => { try { value ? sessionStorage.setItem('rapid-morph', value) : sessionStorage.removeItem('rapid-morph'); } catch (_) {} };
    const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
    const normalClick = e => e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey;
    const landing = document.querySelector('.rapid-landing');
    if (landing) {
        if ('IntersectionObserver' in window && !reduced.matches) {
            const reveals = [...document.querySelectorAll('.rapid-reveal')];
            const reveal = new IntersectionObserver(entries => entries.forEach(entry => {
                if (entry.isIntersecting) { entry.target.classList.add('is-visible'); reveal.unobserve(entry.target); }
            }), {threshold: 0.08});
            root.classList.add('rapid-motion');
            reveals.forEach(el => { if (el.getBoundingClientRect().top < innerHeight) el.classList.add('is-visible'); else reveal.observe(el); });
        }
        if ('IntersectionObserver' in window) {
            const links = [...document.querySelectorAll('.rapid-links a')];
            const nav = new IntersectionObserver(entries => entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                links.forEach(a => { if (a.hash === '#' + entry.target.id) a.setAttribute('aria-current','location'); else a.removeAttribute('aria-current'); });
            }), {rootMargin:'-25% 0px -40% 0px'});
            document.querySelectorAll('.rapid-page').forEach(el => nav.observe(el));
        }
        let leaving = false;
        document.querySelectorAll('[data-morph-enter]').forEach(link => link.addEventListener('click', async e => {
            if (!normalClick(e) || reduced.matches || !Element.prototype.animate) return;
            e.preventDefault(); if (leaving) return; leaving = true;
            setFlag('enter'); root.classList.add('rapid-leaving');
            await wait(250); location.assign(link.href);
        }));
        addEventListener('pageshow', () => { leaving = false; root.classList.remove('rapid-leaving'); });
        return;
    }
    const shell = document.querySelector('.rapid-login .gate-shell');
    if (!shell) return;
    const intro = shell.querySelector('.gate-intro');
    const brand = intro.querySelector('.rapid-login-brand');
    const form = shell.querySelector('.gate-card');
    const rect = el => {const r = el.getBoundingClientRect(); return {left:r.left,top:r.top,width:r.width,height:r.height};};
    const center = (w,h) => ({left:(innerWidth-w)/2,top:(innerHeight-h)/2,width:w,height:h});
    const cssRect = r => Object.fromEntries(Object.entries(r).map(([key,val])=>[key,`${val}px`]));
    const place = (el,r) => Object.assign(el.style,cssRect(r));
    const tween = async (el, from, to, duration, extraFrom={},extraTo={}) => {
        const anim = el.animate([{...cssRect(from),...extraFrom},{...cssRect(to),...extraTo}],{duration,easing:'cubic-bezier(.22,.75,.2,1)',fill:'forwards'});
        await anim.finished; place(el,to); Object.assign(el.style,extraTo); anim.cancel();
    };
    function overlay() {
        const layer = document.createElement('div'); layer.className='rapid-morph-overlay'; layer.setAttribute('aria-hidden','true');
        const panel = document.createElement('div');panel.className='rapid-morph-panel';
        const logo = document.createElement('div');logo.className='rapid-morph-logo';
        const src=brand.querySelector('img'),pic=document.createElement('img');pic.src=src.currentSrc||src.src;pic.alt='';pic.decoding='sync';logo.append(pic);
        const copy = document.createElement('div');copy.className='rapid-morph-copy';
        const title = document.createElement('strong');title.textContent=intro.querySelector('h1').textContent;
        const desc=document.createElement('p');desc.textContent=intro.querySelector('p').textContent;copy.append(title,desc);
        layer.append(panel,logo,copy);document.body.append(layer);return {layer,panel,logo,copy};
    }
    function frames() {
        const w=Math.min(350,innerWidth*.78),h=Math.min(450,innerHeight*.76);
        const card=center(w,h), big=center(Math.min(290,innerWidth*.62),Math.min(290,innerHeight*.5));
        const middle={left:card.left+18,top:card.top+18,width:w-36,height:h*.42};
        const text={left:card.left+18,top:middle.top+middle.height+18,width:w-36,height:h*.42};
        return {card,big,middle,text,target:rect(intro),targetLogo:rect(brand)};
    }
    let running=false;
    async function enter() {
        if (running) return; running=true; let layer;
        try {
            const f=frames(), o=overlay(); layer=o.layer;
            place(o.panel,f.big);o.panel.style.opacity='0';place(o.logo,f.big);place(o.copy,f.text);o.copy.style.opacity='0';
            // Frame 6: logo on white; frame 7: central blue card; frame 8: card moves left and form appears.
            await wait(220);
            await Promise.all([tween(o.panel,f.big,f.card,470,{opacity:0},{opacity:1}),tween(o.logo,f.big,f.middle,470,{borderRadius:'0px'},{borderRadius:'24px'})]);
            await o.copy.animate([{opacity:0,transform:'translateY(8px)'},{opacity:1,transform:'none'}],{duration:200,fill:'forwards'}).finished;
            await wait(130);
            // Teks ikut bergeser bersama panel (tidak tertinggal di tengah) sambil memudar.
            const dx=f.target.left-f.card.left, dy=f.target.top-f.card.top;
            o.copy.animate([{opacity:1,transform:'none'},{opacity:0,transform:`translate(${dx}px,${dy}px)`}],{duration:340,easing:'cubic-bezier(.22,.75,.2,1)',fill:'forwards'});
            await Promise.all([tween(o.panel,f.card,f.target,540),tween(o.logo,f.middle,f.targetLogo,540)]);
            root.classList.remove('rapid-morph-pending');form.classList.add('rapid-form-reveal');
            // Panel sudah persis di atas intro asli: pudarkan hanya latar putih (aman untuk mode gelap).
            o.copy.style.visibility='hidden';
            await layer.animate([{backgroundColor:'rgb(255,255,255)'},{backgroundColor:'rgba(255,255,255,0)'}],{duration:220,fill:'forwards'}).finished;
        } catch (_) {} finally { layer?.remove();root.classList.remove('rapid-morph-pending');running=false; }
    }
    const flag=getFlag();setFlag(null);
    if (flag==='enter' && root.classList.contains('rapid-morph-pending') && !reduced.matches && Element.prototype.animate) enter();
    else root.classList.remove('rapid-morph-pending');
    document.querySelectorAll('[data-morph-back]').forEach(link=>link.addEventListener('click',async e=>{
        if(!normalClick(e)||reduced.matches||!Element.prototype.animate||running)return;
        e.preventDefault();running=true;let layer;
        try {
            const f=frames(),o=overlay();layer=o.layer;layer.animate([{backgroundColor:'rgba(255,255,255,0)'},{backgroundColor:'rgb(255,255,255)'}],{duration:260,fill:'forwards'});place(o.panel,f.target);place(o.logo,f.targetLogo);place(o.copy,f.text);o.copy.style.opacity='0';
            await Promise.all([tween(o.panel,f.target,f.card,460),tween(o.logo,f.targetLogo,f.middle,460)]);
            await o.copy.animate([{opacity:0},{opacity:1}],{duration:150,fill:'forwards'}).finished;await wait(100);
            o.copy.style.visibility='hidden';
            await Promise.all([tween(o.panel,f.card,f.big,380,{opacity:1},{opacity:0}),tween(o.logo,f.middle,f.big,380)]);
        } catch (_) { layer?.remove();running=false; } finally { location.assign(link.href); }
    }));
    addEventListener('pageshow',e=>{if(e.persisted){root.classList.remove('rapid-morph-pending');document.querySelectorAll('.rapid-morph-overlay').forEach(el=>el.remove());running=false;}});
})();
