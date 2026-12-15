// Atalhos das seções no celular: mostra só as seções que existem na página e destaca a que está na tela.
const SECTIONS = [
    ['servicos', 'Serviços'],
    ['resultados', 'Resultados'],
    ['avaliacoes', 'Avaliações'],
    ['localizacao', 'Onde fica'],
    ['agendar', 'Agendar'],
    ['contato', 'Contato'],
];

export default function sectionNav() {
    return {
        items: [],
        active: null,
        visible: false,

        init() {
            this.items = SECTIONS.filter(([id]) => document.getElementById(id)).map(([id, label]) => ({ id, label }));
            const update = () => this.update();
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update, { passive: true });
            update();
        },

        update() {
            const first = document.getElementById(this.items[0]?.id);
            this.visible = Boolean(first) && window.scrollY > first.offsetTop - 160;

            const line = 140; // logo abaixo do cabeçalho
            let current = null;
            for (const { id } of this.items) {
                if (document.getElementById(id).getBoundingClientRect().top <= line) current = id;
            }
            if (current !== this.active) {
                this.active = current;
                // Mantém o atalho ativo visível na faixa.
                this.$nextTick(() => this.$el.querySelector('.bg-white')?.scrollIntoView({ inline: 'center', block: 'nearest' }));
            }
        },
    };
}
