import './bootstrap';

/* ========== قائمة الموبايل ========== */
function initMobileMenu() {
    const toggle = document.getElementById('menu-toggle');
    const menu = document.getElementById('mobile-menu');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'إغلاق القائمة' : 'فتح القائمة');
    };

    toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));
    menu.querySelectorAll('[data-close-menu]').forEach((link) =>
        link.addEventListener('click', () => setOpen(false))
    );
}

/* ========== الهيدر الشفّاف فوق الهيرو (الرئيسية): يصير أبيض عند التمرير ========== */
function initTransparentHeader() {
    const header = document.querySelector('[data-transparent-header]');
    if (!header) return;

    const THRESHOLD = 40;
    const sync = () => header.classList.toggle('is-solid', window.scrollY > THRESHOLD);
    sync(); // الحالة الصح لو الصفحة محمّلة وهي متمرّرة
    window.addEventListener('scroll', sync, { passive: true });
}

/* ========== سلايدر الهيرو (crossfade، RTL، تشغيل/إيقاف، أسهم، نقط، سحب، a11y) ========== */
function initHeroSlider(root) {
    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
    const btnNext = root.querySelector('[data-hero-next]');
    const btnPrev = root.querySelector('[data-hero-prev]');
    const btnPlay = root.querySelector('[data-hero-playpause]');
    const area = root.querySelector('[data-hero-slides]');
    const n = slides.length;
    if (n < 2) return; // شريحة واحدة: تفضل ظاهرة من غير تحكّم

    const DELAY = 5000;
    let i = 0;
    let timer = null;
    let paused = false; // تشغيل تلقائي دايماً (مع زر إيقاف يدوي) — طلب صاحب الموقع

    const render = () => {
        slides.forEach((s, k) => {
            const active = k === i;
            s.classList.toggle('is-active', active);
            if (active) {
                s.removeAttribute('aria-hidden');
                s.removeAttribute('inert');
            } else {
                s.setAttribute('aria-hidden', 'true');
                s.setAttribute('inert', '');
            }
        });
        dots.forEach((d, k) => {
            d.classList.toggle('is-active', k === i);
            k === i ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current');
        });
    };

    const go = (idx) => { i = (idx + n) % n; render(); };
    const next = () => go(i + 1);
    const prev = () => go(i - 1);

    const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
    const run = () => { if (paused) return; stop(); timer = setInterval(next, DELAY); };

    const setPaused = (p) => {
        paused = p;
        if (btnPlay) {
            btnPlay.classList.toggle('is-paused', p);
            btnPlay.setAttribute('aria-label', p ? 'تشغيل التبديل التلقائي' : 'إيقاف التبديل التلقائي');
        }
        p ? stop() : run();
    };

    btnNext && btnNext.addEventListener('click', () => { next(); run(); });
    btnPrev && btnPrev.addEventListener('click', () => { prev(); run(); });
    dots.forEach((d, k) => d.addEventListener('click', () => { go(k); run(); }));
    btnPlay && btnPlay.addEventListener('click', () => setPaused(!paused));

    // ملاحظة: مفيش وقوف عند مرور الماوس — الهيرو بيملا الشاشة فالوقوف كان بيمنع
    // التشغيل التلقائي على الكمبيوتر. الإيقاف متاح يدوياً من زر التشغيل/الإيقاف.

    // السحب بالإصبع (RTL: سحب لليسار = التالي)
    let x0 = null;
    area && area.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    area && area.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); run(); }
        x0 = null;
    }, { passive: true });

    render();
    setPaused(false); // يبدأ التشغيل التلقائي ويضبط الزر
}

/* ========== زراير "اطلب الخدمة": تختار الخدمة في الفورم تلقائياً ========== */
function initServicePreselect() {
    document.querySelectorAll('[data-service]').forEach((link) => {
        link.addEventListener('click', () => {
            const value = link.getAttribute('data-service');
            const select = document.getElementById('service');
            if (!select) return;
            const match = Array.from(select.options).find((o) => o.value === value);
            if (match) {
                select.value = value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
}

/* ========== معالج تشخيص العطل (العرض ← الاحتمالات ← التوصية) ========== */
function initDiagnose(root) {
    const step1 = root.querySelector('[data-step1]');
    const results = Array.from(root.querySelectorAll('[data-result]'));
    const psteps = Array.from(root.querySelectorAll('[data-progress] [data-pstep]'));
    if (!step1 || results.length === 0) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scrollTop = () => root.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    const show = (el, on) => { if (el) el.hidden = !on; };
    const setProgress = (n) =>
        psteps.forEach((p) => p.classList.toggle('is-active', Number(p.dataset.pstep) <= n));

    // الحالة الابتدائية: الخطوة ١ بس، والنتايج والتوصيات مخفية.
    const resetRecos = () =>
        root.querySelectorAll('[data-show-reco]').forEach((b) => (b.hidden = false));
    results.forEach((r) => {
        show(r, false);
        show(r.querySelector('[data-sub-reco]'), false);
    });
    setProgress(1);

    root.querySelectorAll('[data-go]').forEach((btn) =>
        btn.addEventListener('click', () => {
            const id = btn.dataset.go;
            show(step1, false);
            resetRecos();
            results.forEach((r) => {
                const match = r.dataset.result === id;
                show(r, match);
                if (match) show(r.querySelector('[data-sub-reco]'), false);
            });
            setProgress(2);
            scrollTop();
        })
    );

    root.querySelectorAll('[data-show-reco]').forEach((btn) =>
        btn.addEventListener('click', () => {
            const result = btn.closest('[data-result]');
            show(result.querySelector('[data-sub-reco]'), true);
            btn.hidden = true;
            setProgress(3);
        })
    );

    root.querySelectorAll('[data-reset]').forEach((btn) =>
        btn.addEventListener('click', () => {
            results.forEach((r) => show(r, false));
            resetRecos();
            show(step1, true);
            setProgress(1);
            scrollTop();
        })
    );
}

/* ========== حاسبة قدرة التكييف المناسب للغرفة (تقديرية) ========== */
function initAcCalculator() {
    const form = document.querySelector('[data-ac-calc]');
    if (!form) return;

    const byId = (id) => document.getElementById(id);
    const result = document.querySelector('[data-ac-result]');
    const errEl = form.querySelector('[data-ac-error]');
    const hpEl = result.querySelector('[data-ac-hp]');
    const hpLabelEl = result.querySelector('[data-ac-hp-label]');
    const btuEl = result.querySelector('[data-ac-btu]');
    const areaEl = result.querySelector('[data-ac-area]');
    const noteEl = result.querySelector('[data-ac-note]');

    // المقاسات والمعامل جايين من الصفحة (data-ac-config ← الداشبورد/الكونفيج) عشان يطابقوا سلم الأسعار.
    // مفيش مقاسات ثابتة هنا: لو البيانات ناقصة الحاسبة مبتشتغلش بدل ما تطلع قدرة مش موجودة.
    let cfg = {};
    try { cfg = JSON.parse(form.dataset.acConfig || '{}'); } catch (_) { cfg = {}; }
    const sizes = (Array.isArray(cfg.sizes) ? cfg.sizes : [])
        .filter((s) => s && s.btu > 0 && s.label)
        .sort((a, b) => a.btu - b.btu);
    const btuPerM2 = Number(cfg.btuPerM2) > 0 ? Number(cfg.btuPerM2) : 0;
    const peopleBtu = Number(cfg.peopleBtu) > 0 ? Number(cfg.peopleBtu) : 0;
    if (!sizes.length || !btuPerM2) return;
    const maxBtu = sizes[sizes.length - 1].btu;
    const sunFactor = { low: 0.9, medium: 1.0, high: 1.15 };
    const fmt = (n) => n.toLocaleString('ar-EG');

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const L = parseFloat(byId('acLength').value);
        const W = parseFloat(byId('acWidth').value);
        let H = parseFloat(byId('acHeight').value);
        const sun = byId('acSun').value;
        const people = parseInt(byId('acPeople').value, 10);

        if (!(L > 0) || !(W > 0)) {
            errEl.textContent = 'اكتب طول وعرض الغرفة بالمتر الأول.';
            errEl.classList.remove('hidden');
            result.classList.add('hidden');
            (!(L > 0) ? byId('acLength') : byId('acWidth')).focus();
            return;
        }
        errEl.classList.add('hidden');
        if (!(H > 0)) { H = 2.8; }

        const area = L * W;
        const heightFactor = Math.max(1, H / 2.8);
        const sf = sunFactor[sun] || 1;
        let btu = area * btuPerM2 * heightFactor * sf;
        if (people > 2) { btu += (people - 2) * peopleBtu; }

        const btuRounded = Math.round(btu / 500) * 500;
        const overMax = btu > maxBtu;
        const pick = sizes.find((s) => btu <= s.btu) || sizes[sizes.length - 1];

        hpEl.textContent = overMax ? (cfg.overLabel || pick.label) : pick.label;
        if (hpLabelEl) {
            const lbl = overMax ? hpLabelEl.dataset.labelOver : hpLabelEl.dataset.labelNormal;
            if (lbl) hpLabelEl.textContent = lbl;
        }
        btuEl.textContent = '≈ ' + fmt(btuRounded) + ' BTU';
        areaEl.textContent = fmt(Math.round(area * 10) / 10) + ' م²';
        noteEl.textContent = overMax
            ? 'المساحة كبيرة — غالباً محتاج أكتر من وحدة أو قدرة عالية مع توزيع صح. ننصح بمعاينة فني لتحديد أفضل حل.'
            : 'ده تقدير للقدرة الأنسب. لو غرفتك آخر دور أو واجهتها زجاج كبير، فكّر في القدرة الأعلى اللي فوقها مباشرة. المعاينة بتأكّد الاختيار.';

        result.classList.remove('hidden');
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        result.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest' });
    });

    form.addEventListener('reset', () => {
        errEl.classList.add('hidden');
        result.classList.add('hidden');
    });
}

/* ========== حاسبة عقود الشركات (/corporate-ac-contracts) — تقديرية ========== */
// نفس معادلة App\Support\CorporateContracts::estimate (السيرفر بيعيد الحساب عند الإرسال).
function initCorporateCalculator() {
    const root = document.querySelector('[data-corp-calc]');
    if (!root) return;

    let cfg = {};
    try { cfg = JSON.parse(root.dataset.corpConfig || '{}'); } catch (_) { cfg = {}; }
    const types = Array.isArray(cfg.types) ? cfg.types : [];
    const freqs = Array.isArray(cfg.freqs) ? cfg.freqs : [];
    if (!types.length || !freqs.length) return;
    const slas = Array.isArray(cfg.slas) ? cfg.slas : [];
    const tiers = Array.isArray(cfg.tiers) ? cfg.tiers : [];
    const vat = Number(cfg.vat) || 0;
    const minUnits = Number(cfg.minUnits) || 0;
    const maxPer = Number(cfg.maxPerType) || 2000;

    const out = (k) => root.querySelector(`[data-corp-out="${k}"]`);
    const money = (n) => Math.round(n).toLocaleString('ar-EG') + ' ج.م';
    const quote = document.querySelector('[data-corp-quote]');
    const sync = (k) => quote && quote.querySelector(`[data-corp-sync="${k}"]`);
    const discountRow = root.querySelector('[data-corp-row="discount"]');
    const minWarn = root.querySelector('[data-corp-min-warning]');
    let tracked = false;

    const checked = (sel) => {
        const el = root.querySelector(sel + ':checked');
        return el ? parseInt(el.value, 10) : -1;
    };

    function calc(fromUser) {
        let perVisit = 0;
        let units = 0;
        types.forEach((t) => {
            const input = root.querySelector(`[data-corp-unit="${t.key}"]`);
            const n = Math.max(0, Math.min(maxPer, parseInt(input && input.value, 10) || 0));
            perVisit += n * t.rate;
            units += n;
            const target = sync('unit-' + t.key);
            if (target && fromUser) target.value = n > 0 ? n : '';
        });

        const fi = checked('[data-corp-freq]');
        const si = checked('[data-corp-sla]');
        const freq = freqs[fi] || freqs[0];
        const sla = slas[si] || null;
        if (fromUser) {
            const f = sync('frequency'); if (f) f.value = String(freqs.indexOf(freq));
            const s = sync('sla'); if (s) s.value = sla ? String(si) : '';
        }

        let discount = 0;
        tiers.forEach((t) => { if (units >= t.min_units) discount = t.percent; });

        const empty = units === 0;
        const net = perVisit * freq.visits * (1 - discount / 100) * (1 + (sla ? sla.percent : 0) / 100);
        const gross = net * (1 + vat / 100);

        out('annual_total').textContent = empty ? '—' : money(gross);
        out('per_visit').textContent = empty ? '—' : money(perVisit);
        if (out('annual_net')) out('annual_net').textContent = empty ? '—' : money(net);
        out('monthly').textContent = empty ? '—' : money(gross / 12);
        out('monthly_per_unit').textContent = empty ? '—' : money(gross / 12 / units);
        if (discountRow) {
            discountRow.hidden = empty || discount <= 0;
            out('discount').textContent = discount.toLocaleString('ar-EG') + '٪';
        }
        if (minWarn) minWarn.hidden = empty || !minUnits || units >= minUnits;

        if (fromUser && !tracked && !empty) {
            tracked = true;
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ event: 'b2b_calculator_used' });
            if (typeof window.gtag === 'function') window.gtag('event', 'b2b_calculator_used');
        }
    }

    root.addEventListener('input', () => calc(true));
    root.addEventListener('change', () => calc(true));
    calc(false);
}

/* ========== تتبّع ضغطات أزرار التواصل (اتصال / واتساب) ========== */
function initContactClickTracking() {
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href^="tel:"], a[href*="wa.me"], a[href^="whatsapp:"], a[href*="api.whatsapp.com"]');
        if (!a) return;

        const href = a.getAttribute('href') || '';
        const type = href.startsWith('tel:') ? 'call' : 'whatsapp';
        const url = '/t/click?type=' + type + '&path=' + encodeURIComponent(location.pathname);

        try {
            if (navigator.sendBeacon) {
                navigator.sendBeacon(url);
            } else {
                fetch(url, { method: 'POST', keepalive: true });
            }
        } catch (_) { /* التتبّع مش حرج */ }
    }, { capture: true });
}

/* ========== فورم بيتبعت مرة واحدة (data-submit-once) ==========
   الزرار بيتقفل ويكتب data-loading-text أول ما الطلب يبدأ (مفيش إرسال مرتين بالدبل كليك)،
   وبيرجع يشتغل لو الزائر رجع للصفحة بزرار Back (bfcache).
   ولو الصفحة رجعت بأخطاء: التركيز بيروح لأول خانة فيها aria-invalid. */
function initSubmitOnce() {
    const forms = document.querySelectorAll('form[data-submit-once]');
    if (!forms.length) return;

    const reset = () => forms.forEach((form) => {
        const btn = form.querySelector('[type="submit"]');
        if (btn && btn.dataset.idleText) {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.textContent = btn.dataset.idleText;
        }
    });

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('[type="submit"]');
            if (!btn || btn.disabled) return;
            btn.dataset.idleText = btn.textContent.trim();
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
        });

        // بعد الـ load: الانتقال لـ #write بيرجّع التركيز للصفحة نفسها، فلازم نركّز بعده.
        const firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) {
            const focusIt = () => setTimeout(() => firstInvalid.focus(), 50);
            if (document.readyState === 'complete') focusIt();
            else window.addEventListener('load', focusIt, { once: true });
        }
    });

    window.addEventListener('pageshow', (e) => { if (e.persisted) reset(); });
}

/* ========== نافذة البحث: فتح/قفل + اقتراحات لحظية من /search/suggest ========== */
function initSearch() {
    const dialog = document.getElementById('site-search');
    if (!dialog || typeof dialog.showModal !== 'function') return; // اللينك بيودّي على /search

    const input = dialog.querySelector('input[name="q"]');
    const list = dialog.querySelector('[data-search-results]');
    const status = dialog.querySelector('[data-search-status]');
    const popular = dialog.querySelector('[data-search-popular]');
    const all = dialog.querySelector('[data-search-all]');
    const cache = new Map();
    let timer = null;
    let request = null;

    const open = () => {
        if (dialog.open) return;
        dialog.showModal();
        input.focus();
        input.select();
    };

    document.querySelectorAll('[data-search-open]').forEach((link) =>
        link.addEventListener('click', (e) => {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            e.preventDefault();
            open();
        })
    );
    dialog.querySelector('[data-search-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => {
        if (e.target !== dialog) return; // padding النافذة نفسها مش خلفية
        const r = dialog.getBoundingClientRect();
        const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
        if (!inside) dialog.close();
    });

    // textContent بس — مفيش HTML من السيرفر بيتحقن في الصفحة.
    const render = (q, items, failed = false) => {
        list.replaceChildren(...items.map((item) => {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = item.url;
            a.className = 'flex items-baseline justify-between gap-4 rounded-lg px-2 py-3 text-ink hover:bg-surface hover:text-brand';
            const title = document.createElement('span');
            title.className = 'min-w-0 font-semibold';
            title.textContent = item.title;
            const type = document.createElement('span');
            type.className = 'shrink-0 text-sm text-muted';
            type.textContent = item.type;
            a.append(title, type);
            li.append(a);
            return li;
        }));
        status.textContent = failed ? status.dataset.error
            : (q && !items.length ? status.dataset.empty.replace(':q', () => q) : '');
        if (popular) popular.hidden = items.length > 0;
        all.hidden = !items.length;
        all.href = `${dialog.querySelector('form').action}?q=${encodeURIComponent(q)}`;
    };

    const suggest = async () => {
        const q = input.value.trim();
        request?.abort();
        if (q.length < 2) return render('', []);
        if (cache.has(q)) return render(q, cache.get(q));

        const current = (request = new AbortController());
        try {
            const res = await fetch(`${dialog.dataset.suggestUrl}?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' }, signal: current.signal,
            });
            if (!res.ok) throw new Error(String(res.status));
            const { items } = await res.json();
            cache.set(q, items);
            if (request === current) render(q, items);
        } catch (e) {
            if (e.name !== 'AbortError' && request === current) render(q, [], true);
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(suggest, 180);
    });

    // الأسهم بتتنقّل بين الخانة والاقتراحات.
    dialog.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        const stops = [input, ...list.querySelectorAll('a')];
        const i = stops.indexOf(document.activeElement);
        if (i === -1 || stops.length === 1) return;
        e.preventDefault();
        stops[(i + (e.key === 'ArrowDown' ? 1 : -1) + stops.length) % stops.length].focus();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initSearch();
    initTransparentHeader();
    initAcCalculator();
    initCorporateCalculator();
    document.querySelectorAll('[data-hero-slider]').forEach(initHeroSlider);
    initServicePreselect();
    document.querySelectorAll('[data-diagnose]').forEach(initDiagnose);
    initContactClickTracking();
    initSubmitOnce();
});
