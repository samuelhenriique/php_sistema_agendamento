/**
 * Carrossel com rolagem nativa (dedo funciona normalmente) que avança sozinho.
 * Pausa quando a pessoa toca, quando sai da tela e com "reduzir movimento".
 * Só roda quando há conteúdo escondido (no desktop vira grade e fica parado).
 */
export default (interval = 3500) => ({
    index: 0,
    count: 0,
    timer: null,
    pausedUntil: 0,
    visible: true,

    init() {
        const track = this.$refs.track;
        this.count = track.children.length;

        track.addEventListener('scroll', () => (this.index = this.current()), { passive: true });
        ['touchstart', 'pointerdown', 'wheel'].forEach((e) =>
            track.addEventListener(e, () => (this.pausedUntil = Date.now() + 6000), { passive: true }),
        );

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        this.timer = setInterval(() => this.tick(), interval);
    },

    destroy() {
        clearInterval(this.timer);
    },

    get scrollable() {
        const t = this.$refs.track;
        return t && t.scrollWidth > t.clientWidth + 4;
    },

    current() {
        const t = this.$refs.track;
        const items = [...t.children];
        const left = t.scrollLeft;
        let best = 0;
        items.forEach((el, i) => {
            if (Math.abs(el.offsetLeft - t.offsetLeft - left) < Math.abs(items[best].offsetLeft - t.offsetLeft - left)) best = i;
        });
        return t.scrollLeft + t.clientWidth >= t.scrollWidth - 4 ? items.length - 1 : best;
    },

    tick() {
        if (!this.visible || Date.now() < this.pausedUntil || !this.scrollable || document.hidden) return;
        this.go(this.index + 1 >= this.count ? 0 : this.index + 1);
    },

    go(i) {
        const t = this.$refs.track;
        const el = t.children[i];
        if (!el) return;
        t.scrollTo({ left: el.offsetLeft - t.offsetLeft - parseFloat(getComputedStyle(t).scrollPaddingLeft || 0), behavior: 'smooth' });
        this.index = i;
    },
});
