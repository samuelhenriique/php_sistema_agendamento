/**
 * Animações ao rolar a página:
 * - data-revelar: o elemento sobe e aparece quando entra na tela;
 * - data-revelar-grupo: os filhos aparecem um depois do outro;
 * - data-contar="5.0" (data-casas="1"): o número conta do zero quando aparece.
 * O que já está na tela ao abrir não é escondido (sem "piscar"), e nada roda com "reduzir movimento".
 */

const reduzir = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function revelar() {
    document.querySelectorAll('[data-revelar-grupo]').forEach((grupo) => {
        [...grupo.children].forEach((filho, i) => {
            filho.setAttribute('data-revelar', '');
            filho.style.setProperty('--i', String(i % 6));
        });
    });

    const alvos = [...document.querySelectorAll('[data-revelar]')]
        .filter((el) => el.getBoundingClientRect().top > window.innerHeight * 0.92);
    if (!alvos.length) return;

    // Confere a cada rolagem (uma vez por quadro): mostra o que entrou na tela ou já passou para cima,
    // inclusive quando a página pula direto para baixo (link "Agendar").
    let pendentes = alvos;
    let agendado = false;
    const conferir = () => {
        agendado = false;
        const limite = window.innerHeight * 0.92;
        pendentes = pendentes.filter((el) => {
            if (el.getBoundingClientRect().top < limite) {
                el.classList.add('revelado');
                return false;
            }
            return true;
        });
        if (!pendentes.length) {
            window.removeEventListener('scroll', aoRolar);
            window.removeEventListener('resize', aoRolar);
        }
    };
    const aoRolar = () => {
        if (!agendado) {
            agendado = true;
            requestAnimationFrame(conferir);
        }
    };

    alvos.forEach((el) => el.classList.add('revelar'));
    window.addEventListener('scroll', aoRolar, { passive: true });
    window.addEventListener('resize', aoRolar, { passive: true });
}

function contar() {
    const alvos = document.querySelectorAll('[data-contar]');
    if (!alvos.length) return;

    const animar = (el) => {
        const valor = parseFloat(el.dataset.contar);
        const casas = parseInt(el.dataset.casas ?? '0', 10);
        const formato = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: casas, maximumFractionDigits: casas });
        const final = el.textContent;
        const duracao = 1100;
        let inicio = null;

        const passo = (agora) => {
            inicio ??= agora;
            const t = Math.min(1, (agora - inicio) / duracao);
            const suave = 1 - (1 - t) ** 3;
            el.textContent = formato.format(valor * suave);
            if (t < 1) requestAnimationFrame(passo);
            else el.textContent = final; // termina exatamente no texto original
        };
        el.textContent = formato.format(0);
        requestAnimationFrame(passo);
    };

    const obs = new IntersectionObserver((entradas) => {
        entradas.forEach((e) => {
            if (!e.isIntersecting) return;
            animar(e.target);
            obs.unobserve(e.target);
        });
    }, { threshold: 0.6 });

    alvos.forEach((el) => obs.observe(el));
}

export function initAnimacoes() {
    if (reduzir() || !('IntersectionObserver' in window)) return;
    revelar();
    contar();
}
