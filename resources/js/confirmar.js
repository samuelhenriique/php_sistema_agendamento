/**
 * Janela de confirmação no visual do site, no lugar do confirm() do navegador.
 * Uso: <form data-confirm="Remover esta foto?" data-confirm-text="Detalhe opcional"
 *            data-confirm-ok="Sim, remover" data-confirm-cancel="Voltar">
 * Sem data-confirm-ok, o botão usa o verbo da pergunta ("Remover", "Apagar"...).
 */

let aberta = null;

function rotuloPadrao(pergunta) {
    const verbo = pergunta.trim().split(/\s+/)[0] ?? '';
    return /^[A-ZÀ-Ú][a-zà-ú]+(ar|er|ir)$/.test(verbo) ? verbo : 'Confirmar';
}

function fechar(resposta) {
    if (!aberta) return;
    const { el, resolve, antes } = aberta;
    aberta = null;
    el.classList.add('confirm-saindo');
    setTimeout(() => el.remove(), 160);
    document.documentElement.style.overflow = '';
    antes?.focus?.({ preventScroll: true });
    resolve(resposta);
}

export function confirmar({ titulo, texto = '', ok, cancelar = 'Voltar' }) {
    fechar(false);

    return new Promise((resolve) => {
        const el = document.createElement('div');
        el.className = 'confirm-fundo';
        el.innerHTML = `
            <div class="confirm-caixa" role="alertdialog" aria-modal="true" aria-labelledby="confirm-titulo" ${texto ? 'aria-describedby="confirm-texto"' : ''}>
                <span class="confirm-icone" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-6"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                </span>
                <h2 id="confirm-titulo" class="confirm-titulo"></h2>
                ${texto ? '<p id="confirm-texto" class="confirm-texto"></p>' : ''}
                <div class="confirm-botoes">
                    <button type="button" class="btn btn-ghost" data-acao="cancelar"></button>
                    <button type="button" class="btn confirm-ok" data-acao="ok"></button>
                </div>
            </div>`;
        el.querySelector('.confirm-titulo').textContent = titulo;
        if (texto) el.querySelector('.confirm-texto').textContent = texto;
        el.querySelector('[data-acao=cancelar]').textContent = cancelar;
        el.querySelector('[data-acao=ok]').textContent = ok ?? rotuloPadrao(titulo);

        el.addEventListener('click', (e) => {
            const acao = e.target.closest('[data-acao]')?.dataset.acao;
            if (acao) fechar(acao === 'ok');
            else if (e.target === el) fechar(false);
        });
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') fechar(false);
            if (e.key === 'Tab') { // mantém o foco dentro da janela
                const botoes = [...el.querySelectorAll('button')];
                const i = botoes.indexOf(document.activeElement);
                e.preventDefault();
                botoes[(i + (e.shiftKey ? -1 : 1) + botoes.length) % botoes.length].focus();
            }
        });

        aberta = { el, resolve, antes: document.activeElement };
        document.body.append(el);
        document.documentElement.style.overflow = 'hidden';
        // Ação destrutiva: o foco começa no "Voltar".
        requestAnimationFrame(() => el.querySelector('[data-acao=cancelar]').focus({ preventScroll: true }));
    });
}

export function initConfirmar() {
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmado) { delete form.dataset.confirmado; return; }

        e.preventDefault();
        e.stopImmediatePropagation();
        const enviar = await confirmar({
            titulo: form.dataset.confirm,
            texto: form.dataset.confirmText,
            ok: form.dataset.confirmOk,
            cancelar: form.dataset.confirmCancel,
        });
        if (!enviar) return;
        form.dataset.confirmado = '1';
        form.requestSubmit(e.submitter ?? undefined);
    }, true);
}
