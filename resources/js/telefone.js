// Mesma conferência do servidor (app/Rules/TelefoneBrasileiro.php), para avisar antes de enviar.

const DDDS = new Set([
    11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 24, 27, 28, 31, 32, 33, 34, 35, 37, 38,
    41, 42, 43, 44, 45, 46, 47, 48, 49, 51, 53, 54, 55, 61, 62, 63, 64, 65, 66, 67, 68, 69,
    71, 73, 74, 75, 77, 79, 81, 82, 83, 84, 85, 86, 87, 88, 89, 91, 92, 93, 94, 95, 96, 97, 98, 99,
]);

export function phoneDigits(phone) {
    let d = String(phone ?? '').replace(/\D/g, '');
    if (d.length >= 12 && d.startsWith('55')) d = d.slice(2);
    if (d.length >= 11 && d.startsWith('0')) d = d.slice(1);
    return d;
}

/** Mensagem do problema, ou '' se o número é válido. */
export function phoneProblem(phone) {
    const d = phoneDigits(phone);
    if (d.length < 10 || d.length > 11) return 'Informe o telefone com DDD, ex.: (48) 99999-9999.';
    if (!DDDS.has(Number(d.slice(0, 2)))) return 'DDD inválido. Confira os 2 primeiros números.';

    const n = d.slice(2);
    if (n.length === 9 && n[0] !== '9') return 'Celular começa com 9 depois do DDD. Confira o número.';
    if (n.length === 8 && n[0] >= '6') return 'Parece um celular sem o 9 na frente. Ex.: (48) 99999-9999.';
    if (n.length === 8 && n[0] < '2') return 'Número de telefone inválido. Confira os dígitos.';

    const tail = n.slice(-8);
    if (new Set(tail).size === 1 || '0123456789'.includes(tail) || '9876543210'.includes(tail)) {
        return 'Esse número não parece real. Confira o telefone.';
    }
    return '';
}

/**
 * Aviso para mostrar no campo: só depois que a pessoa saiu do campo (blur),
 * ou na hora quando o DDD já está errado, para não reclamar enquanto ainda digita.
 */
export function phoneHint(phone, touched) {
    const d = phoneDigits(phone);
    if (!d.length) return '';
    if (d.length >= 2 && !DDDS.has(Number(d.slice(0, 2)))) return 'DDD inválido. Confira os 2 primeiros números.';
    return touched || d.length >= 10 ? phoneProblem(phone) : '';
}
