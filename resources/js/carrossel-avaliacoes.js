// Carrossel das avaliações: avança sozinho a cada poucos segundos e volta ao início no fim.
// Pausa com o mouse em cima, no toque e com o foco do teclado; fica parado se o usuário pediu menos movimento.
export default function reviewCarousel(interval = 4500) {
    return {
        timer: null,
        resumeTimer: null,

        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.resume(0);
        },

        next() {
            const track = this.$refs.track;
            const cards = [...track.children];
            if (cards.length < 2 || track.scrollWidth <= track.clientWidth + 4) return; // tudo já cabe na tela

            const pad = parseFloat(getComputedStyle(track).paddingLeft) || 0;
            // Posição de rolagem que deixa o card alinhado ao início da faixa.
            const left = (c) => track.scrollLeft + c.getBoundingClientRect().left - track.getBoundingClientRect().left - pad;
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
            const current = cards.findIndex((c) => left(c) >= track.scrollLeft - 4);
            const target = atEnd ? cards[0] : cards[Math.min(current + 1, cards.length - 1)];

            track.scrollTo({ left: left(target), behavior: 'smooth' });
        },

        pause() {
            clearInterval(this.timer);
            clearTimeout(this.resumeTimer);
            this.timer = null;
        },

        resume(delay = 1500) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.pause();
            this.resumeTimer = setTimeout(() => {
                this.timer = setInterval(() => document.hidden || this.next(), interval);
            }, delay);
        },

        destroy() {
            this.pause();
        },
    };
}
