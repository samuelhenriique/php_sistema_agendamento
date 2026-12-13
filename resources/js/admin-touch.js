// Painel no celular: aviso de novidades, puxar para atualizar e deslizar para trocar de dia.

const isTouch = () => window.matchMedia('(pointer: coarse)').matches || 'ontouchstart' in window;
const typing = () => {
    const el = document.activeElement;
    return el && (el.matches('input, textarea, select') || el.isContentEditable);
};
const navOpen = () => document.body.classList.contains('max-lg:overflow-hidden');

/* ---------- 1. Pulso: a cada minuto pergunta se a agenda mudou ---------- */
function initPulse() {
    const meta = document.querySelector('meta[name="admin-pulse"]');
    if (!meta) return;

    const url = meta.content;
    const sig = meta.dataset.sig;
    const since = meta.dataset.since;
    let changed = false;
    let hiddenSince = null;

    const pill = document.createElement('button');
    pill.type = 'button';
    pill.className = 'live-pill';
    pill.hidden = true;
    pill.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.2L3 16M3 21v-5h5"/></svg><span></span>';
    pill.addEventListener('click', () => location.reload());
    document.body.appendChild(pill);

    const check = async () => {
        try {
            const res = await fetch(`${url}?desde=${since}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();

            document.querySelectorAll('[data-pending-badge]').forEach((b) => {
                b.textContent = data.pending;
                b.classList.toggle('hidden', !data.pending);
            });

            if (data.sig === sig) return;
            changed = true;
            pill.querySelector('span').textContent = data.new > 0
                ? `${data.new} ${data.new === 1 ? 'novo agendamento' : 'novos agendamentos'} · Atualizar`
                : 'Agenda mudou · Atualizar';
            pill.hidden = false;
            if (data.new > 0) navigator.vibrate?.(30);
        } catch {
            // sem internet: tenta de novo no próximo minuto
        }
    };

    setInterval(() => document.visibilityState === 'visible' && check(), 60_000);

    // Voltou para o app depois de um tempo: se algo mudou, já recarrega sozinho.
    document.addEventListener('visibilitychange', async () => {
        if (document.visibilityState === 'hidden') {
            hiddenSince = Date.now();
            return;
        }
        if (hiddenSince && Date.now() - hiddenSince > 15_000) {
            await check();
            if (changed && !typing()) location.reload();
        }
        hiddenSince = null;
    });
}

/* ---------- 2. Puxar para atualizar ---------- */
function initPullToRefresh() {
    if (!isTouch()) return;

    const THRESHOLD = 72;
    const ind = document.createElement('div');
    ind.className = 'ptr-indicator';
    ind.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5"/></svg>';
    document.body.appendChild(ind);

    let startY = null;
    let startX = 0;
    let pull = 0;

    window.addEventListener('touchstart', (e) => {
        startY = window.scrollY <= 0 && !navOpen() && e.touches.length === 1 && !e.target.closest('[data-no-ptr]') ? e.touches[0].clientY : null;
        startX = e.touches[0].clientX;
        pull = 0;
    }, { passive: true });

    window.addEventListener('touchmove', (e) => {
        if (startY === null) return;
        const dy = e.touches[0].clientY - startY;
        const dx = Math.abs(e.touches[0].clientX - startX);
        if (dy <= 0 || dx > dy || window.scrollY > 0) {
            pull = 0;
            ind.style.cssText = '';
            return;
        }
        pull = Math.min(dy * 0.5, THRESHOLD * 1.4);
        const ready = pull >= THRESHOLD;
        ind.style.opacity = String(Math.min(pull / THRESHOLD, 1));
        ind.style.transform = `translate(-50%, ${pull}px) rotate(${pull * 4}deg)`;
        ind.classList.toggle('is-ready', ready);
    }, { passive: true });

    window.addEventListener('touchend', () => {
        if (startY === null) return;
        startY = null;
        if (pull >= THRESHOLD) {
            ind.classList.add('is-loading');
            ind.style.transform = `translate(-50%, ${THRESHOLD}px)`;
            navigator.vibrate?.(15);
            location.reload();
        } else {
            ind.style.cssText = '';
        }
        pull = 0;
    });
}

/* ---------- 3. Deslizar para o lado: dia (ou semana) anterior / seguinte ---------- */
function initSwipe() {
    const area = document.querySelector('[data-swipe-prev][data-swipe-next]');
    if (!area || !isTouch()) return;

    let x0 = null;
    let y0 = 0;
    let dx = 0;
    let horizontal = null;

    // Se o toque começou numa área que rola para o lado (ex.: semana), deixa ela rolar.
    const scrollsSideways = (el) => {
        for (let n = el; n && n !== area.parentElement; n = n.parentElement) {
            if (n.scrollWidth > n.clientWidth + 2 && /(auto|scroll)/.test(getComputedStyle(n).overflowX)) return true;
        }
        return false;
    };

    area.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1 || scrollsSideways(e.target)) {
            x0 = null;
            return;
        }
        x0 = e.touches[0].clientX;
        y0 = e.touches[0].clientY;
        dx = 0;
        horizontal = null;
        area.style.transition = 'none';
    }, { passive: true });

    area.addEventListener('touchmove', (e) => {
        if (x0 === null) return;
        dx = e.touches[0].clientX - x0;
        const dy = e.touches[0].clientY - y0;
        if (horizontal === null && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
            horizontal = Math.abs(dx) > Math.abs(dy) * 1.3;
        }
        if (horizontal) {
            area.style.transform = `translateX(${dx * 0.35}px)`;
            area.style.opacity = String(1 - Math.min(Math.abs(dx) / 600, 0.35));
        }
    }, { passive: true });

    area.addEventListener('touchend', () => {
        if (x0 === null) return;
        x0 = null;
        area.style.transition = 'transform .2s ease, opacity .2s ease';
        if (horizontal && Math.abs(dx) > 70) {
            const goNext = dx < 0;
            area.style.transform = `translateX(${goNext ? -60 : 60}px)`;
            area.style.opacity = '0.3';
            navigator.vibrate?.(10);
            location.href = goNext ? area.dataset.swipeNext : area.dataset.swipePrev;
        } else {
            area.style.transform = '';
            area.style.opacity = '';
        }
    });
}

export function initAdminTouch() {
    initPulse();
    initPullToRefresh();
    initSwipe();
}
