import { phoneProblem } from './telefone';

/**
 * Painel: novo orçamento. Os serviços marcados viram linhas com o preço do porte
 * (dá para mudar o valor); também dá para adicionar itens livres.
 */
const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

const toCents = (value) => {
    const v = String(value ?? '').trim();
    if (!v) return 0;
    const normalized = v.includes(',') ? v.replace(/\./g, '').replace(',', '.') : v;
    const n = Number(normalized);
    return Number.isFinite(n) ? Math.round(n * 100) : 0;
};

const fromCents = (cents) => (cents / 100).toFixed(2).replace('.', ',');

let nextKey = 1;

export const adminQuote = (config) => ({
    services: config.services ?? [],
    sizes: config.sizes ?? {},
    name: config.old?.customer_name ?? '',
    phone: config.old?.phone ?? '',
    model: config.old?.vehicle_model ?? '',
    size: config.old?.vehicle_size ?? '',
    discount: config.old?.discount ?? '',
    items: (config.old?.items ?? []).map((i) => ({ key: nextKey++, serviceId: null, description: i.description ?? '', price: i.price ?? '' })),
    lookupState: '',
    vehicles: [],

    init() {
        if (!this.items.length) this.addItem();
        // Trocou o porte: atualiza o preço das linhas que vieram de um serviço.
        this.$watch('size', () => {
            this.items.forEach((item) => {
                const s = this.services.find((x) => x.id === item.serviceId);
                const cents = s ? this.priceOf(s) : null;
                if (cents !== null) item.price = fromCents(cents);
            });
        });
    },

    get visibleServices() {
        return this.services.filter((s) => !this.size || (this.size === 'moto') === Boolean(s.moto));
    },

    priceOf(s) {
        if (!s.prices) return s.price;
        if (!this.size || this.size === 'moto') return null;
        return s.prices[this.size] ?? null;
    },

    priceLabel(s) {
        const cents = this.priceOf(s);
        if (cents !== null) return brl.format(cents / 100);
        if (s.prices && !this.size) return 'escolha o porte';
        return 'a definir';
    },

    isChosen(s) {
        return this.items.some((i) => i.serviceId === s.id);
    },

    toggleService(s) {
        if (this.isChosen(s)) {
            this.items = this.items.filter((i) => i.serviceId !== s.id);
        } else {
            // Usa a primeira linha vazia, se houver.
            const cents = this.priceOf(s);
            const empty = this.items.find((i) => !i.serviceId && !i.description.trim() && !String(i.price).trim());
            const row = { key: nextKey++, serviceId: s.id, description: s.name, price: cents !== null ? fromCents(cents) : '' };
            if (empty) Object.assign(empty, row);
            else this.items.push(row);
        }
        if (!this.items.length) this.addItem();
    },

    addItem() {
        this.items.push({ key: nextKey++, serviceId: null, description: '', price: '' });
        this.$nextTick(() => {
            const inputs = this.$root.querySelectorAll('[data-item-description]');
            inputs[inputs.length - 1]?.focus();
        });
    },

    removeItem(item) {
        this.items = this.items.filter((i) => i !== item);
        if (!this.items.length) this.addItem();
    },

    get subtotal() {
        return this.items.reduce((sum, i) => sum + toCents(i.price), 0);
    },

    get discountCents() {
        return Math.min(this.subtotal, toCents(this.discount));
    },

    get total() {
        return this.subtotal - this.discountCents;
    },

    money(cents) {
        return brl.format(cents / 100);
    },

    maskPhone() {
        const d = this.phone.replace(/\D/g, '').slice(0, 11);
        if (d.length <= 2) this.phone = d.length ? `(${d}` : '';
        else if (d.length <= 6) this.phone = `(${d.slice(0, 2)}) ${d.slice(2)}`;
        else if (d.length <= 10) this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
        else this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    },

    async lookup() {
        if (!this.phone || phoneProblem(this.phone)) return;
        this.lookupState = 'loading';
        try {
            const res = await fetch(`${config.lookup}?${new URLSearchParams({ phone: this.phone })}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!data.found) {
                this.lookupState = 'new';
                this.vehicles = [];
                return;
            }
            this.lookupState = 'found';
            if (!this.name) this.name = data.name;
            this.vehicles = data.vehicles ?? [];
            if (!this.model && this.vehicles.length) this.model = this.vehicles[0].model;
            if (!this.size && data.last_size) this.size = data.last_size;
        } catch {
            this.lookupState = '';
        }
    },
});

/** Botão "Enviar PDF": no celular abre o compartilhar com o arquivo (WhatsApp etc.); senão, baixa. */
export const shareQuote = (config) => ({
    busy: false,

    async share() {
        this.busy = true;
        try {
            const res = await fetch(config.url, { headers: { Accept: 'application/pdf' } });
            const blob = await res.blob();
            const file = new File([blob], config.fileName, { type: 'application/pdf' });

            if (navigator.canShare?.({ files: [file] })) {
                await navigator.share({ files: [file], title: config.title });
                return;
            }

            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = config.fileName;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 4000);
        } catch (e) {
            // Cancelou o compartilhar: nada a fazer.
        } finally {
            this.busy = false;
        }
    },
});
