import { phoneHint, phoneProblem } from './telefone';

/**
 * Painel: novo agendamento (cliente que chamou no WhatsApp ou chegou na hora)
 * e seletor de horário para remarcar.
 */
const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

/** Horários livres de um dia (sem antecedência mínima, ignorando o próprio agendamento). */
export const slotPicker = (config) => ({
    date: config.date ?? '',
    time: config.time ?? '',
    slots: [],
    closed: false,
    reason: '',
    loading: false,
    force: false,

    init() {
        this.$watch('date', () => this.load());
        if (this.date) this.load(true);
    },

    get duration() {
        return config.duration ?? 0;
    },

    async load(keep = false) {
        if (!this.date || !this.duration) {
            this.slots = [];
            return;
        }
        this.loading = true;
        const params = new URLSearchParams({ date: this.date, duration: this.duration });
        if (config.ignore) params.append('ignore', config.ignore);
        try {
            const res = await fetch(`${config.slotsUrl}?${params}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            this.slots = data.slots ?? [];
            this.closed = data.closed;
            this.reason = data.reason ?? '';
            if (!keep || !this.slots.some((s) => s.time === this.time && s.available)) {
                if (!this.force) this.time = '';
            }
        } catch {
            this.slots = [];
        } finally {
            this.loading = false;
        }
    },
});

export const adminBooking = (config) => ({
    ...slotPicker(config),
    services: config.services,
    sizes: config.sizes,
    size: config.old.vehicle_size ?? '',
    selected: (config.old.services ?? []).map(Number),
    phone: config.old.phone ?? '',
    phoneTouched: false,

    get phoneError() {
        return phoneHint(this.phone, this.phoneTouched);
    },
    name: config.old.name ?? '',
    email: config.old.email ?? '',
    model: config.old.vehicle_model ?? '',
    plate: config.old.plate ?? '',
    total: config.old.total ?? '',
    totalEdited: Boolean(config.old.total),
    vehicles: [],
    lookupState: '',

    init() {
        this.$watch('date', () => this.load());
        this.$watch('selected', () => this.load(true));
        this.$watch('size', () => {
            // Moto só com serviços de moto (e carro só com os de carro).
            this.selected = this.selected.filter((id) => this.fits(this.services.find((s) => s.id === id)));
            this.load(true);
        });
        if (this.date) this.load(true);
        if (this.phone) this.lookup();
    },

    get duration() {
        return this.chosen.reduce((sum, s) => sum + s.duration, 0);
    },

    get chosen() {
        return this.services.filter((s) => this.selected.includes(s.id));
    },

    fits(s) {
        return !s || !this.size || (this.size === 'moto') === Boolean(s.moto);
    },

    get visibleServices() {
        return this.services.filter((s) => this.fits(s));
    },

    priceOf(s) {
        if (!s.prices) return s.price;
        if (!this.size) return null;
        return s.prices[this.size] ?? null;
    },

    get suggested() {
        return this.chosen.reduce((sum, s) => sum + (this.priceOf(s) ?? 0), 0);
    },

    get hasUndefinedPrice() {
        return this.size && this.chosen.some((s) => this.priceOf(s) === null);
    },

    money(cents) {
        return brl.format(cents / 100);
    },

    minutes(total) {
        const h = Math.floor(total / 60);
        const m = total % 60;
        if (!h) return `${m} min`;
        return m ? `${h}h${String(m).padStart(2, '0')}` : `${h}h`;
    },

    maskPhone() {
        const d = this.phone.replace(/\D/g, '').slice(0, 11);
        if (d.length <= 2) this.phone = d.length ? `(${d}` : '';
        else if (d.length <= 6) this.phone = `(${d.slice(0, 2)}) ${d.slice(2)}`;
        else if (d.length <= 10) this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
        else this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    },

    async lookup() {
        if (phoneProblem(this.phone)) return;
        this.lookupState = 'loading';
        try {
            const res = await fetch(`${config.lookupUrl}?${new URLSearchParams({ phone: this.phone })}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!data.found) {
                this.lookupState = 'new';
                this.vehicles = [];
                return;
            }
            this.lookupState = 'found';
            this.name ||= data.name;
            this.email ||= data.email ?? '';
            this.vehicles = data.vehicles;
            if (!this.model && data.vehicles.length) this.useVehicle(data.vehicles[0]);
            if (!this.size && data.last_size) this.size = data.last_size;
        } catch {
            this.lookupState = '';
        }
    },

    useVehicle(v) {
        this.model = v.model;
        this.plate = v.plate ?? '';
    },

    toggle(id) {
        this.selected = this.selected.includes(id) ? this.selected.filter((s) => s !== id) : [...this.selected, id];
    },
});
