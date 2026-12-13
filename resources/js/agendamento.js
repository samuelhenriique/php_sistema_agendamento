/**
 * Formulário de agendamento em 3 passos (Alpine.js).
 * 1. Serviços  2. Data e horário (consulta /horarios)  3. Dados do cliente.
 * O envio é um POST normal, validado de novo no servidor.
 */

import { phoneHint, phoneProblem } from './telefone';

const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const weekday = new Intl.DateTimeFormat('pt-BR', { weekday: 'short' });
const monthDay = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' });
const longDate = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' });
const monthYear = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' });
const monthShort = new Intl.DateTimeFormat('pt-BR', { month: 'short' });

// Momento em que a página carregou: base para avançar a hora enviada pelo servidor.
const loadedAt = Date.now();

const toIso = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

const fromIso = (s) => {
    const [y, m, d] = s.split('-').map(Number);
    return new Date(y, m - 1, d);
};

const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);

/** Segunda-feira da semana de d. */
const mondayOf = (d) => addDays(d, -((d.getDay() + 6) % 7));

export default (config) => ({
    services: config.services,
    hours: config.hours,
    selected: (config.old.services ?? []).map(Number),
    size: config.old.vehicle_size ?? '',
    sizes: config.sizes ?? {},
    closedDates: config.closedDates ?? {},
    closedReason: '',
    date: config.old.date ?? '',
    time: config.old.time ?? '',
    phone: config.old.phone ?? '',
    phoneTouched: false,
    plate: config.old.plate ?? '',
    paymentMethod: config.old.payment_method ?? '', // o cliente escolhe; nada vem marcado
    paymentError: false,
    paymentMethods: config.paymentMethods ?? {},
    zones: config.zones ?? [],
    pickupBuffer: config.pickupBuffer ?? 0,
    pickup: Boolean(config.old.pickup),
    zoneId: config.old.delivery_zone_id ? Number(config.old.delivery_zone_id) : '',
    step: config.step ?? 1,
    today: null,
    maxDate: null,
    weekStart: null,
    calOpen: false,
    calMonth: null,
    slots: [],
    closed: false,
    loadingSlots: false,
    autoPicking: false,
    clock: Date.now(),
    slotsError: '',
    stepError: '',
    submitting: false,
    inView: false,
    direcao: 'frente', // para que lado o passo desliza

    init() {
        // 'Hoje' vem do servidor (fuso da loja), não do relógio do celular.
        this.today = config.today ? fromIso(config.today) : new Date(new Date().setHours(0, 0, 0, 0));
        setInterval(() => (this.clock = Date.now()), 60000);
        this.maxDate = addDays(this.today, config.maxDaysAhead);
        const anchor = this.date && this.isPickable(fromIso(this.date)) ? fromIso(this.date) : this.today;
        this.weekStart = mondayOf(anchor);
        this.calMonth = new Date(anchor.getFullYear(), anchor.getMonth(), 1);

        if (this.date && this.selected.length) {
            this.loadSlots(true);
        }

        this.$watch('step', (novo, antigo) => {
            this.direcao = novo >= antigo ? 'frente' : 'tras';
        });

        // O total dá um pulinho quando muda.
        this.$watch('total', (novo, antigo) => {
            if (novo === antigo) return;
            this.$nextTick(() => document.querySelectorAll('[data-total]').forEach((el) => {
                el.classList.remove('pulo');
                void el.offsetWidth; // reinicia a animação
                el.classList.add('pulo');
            }));
        });

        this.$watch('selected', () => {
            if (this.date) this.loadSlots();
        });

        // Trocou o porte: tira serviços de outro veículo (moto x carro) e os sob consulta nesse porte.
        this.$watch('size', () => {
            const other = this.chosen.filter((s) => !this.fits(s));
            const blocked = this.chosen.filter((s) => this.fits(s) && this.priceOf(s) === null);
            if (other.length || blocked.length) {
                const out = [...other, ...blocked];
                this.selected = this.selected.filter((id) => !out.some((s) => s.id === id));
            }
            if (blocked.length) {
                this.stepError = `${blocked.map((s) => s.name).join(', ')}: sob consulta para ${this.sizeLabel.toLowerCase()}. Fale no WhatsApp.`;
            } else if (other.length) {
                this.stepError = `Tiramos ${other.map((s) => s.name).join(', ')}: ${other[0].moto ? 'é só para moto' : 'é só para carro'}.`;
            }
        });

        this.$watch('pickup', () => {
            if (!this.pickup) this.zoneId = '';
            if (this.date) this.loadSlots();
        });
    },

    // --- Serviços -------------------------------------------------------
    isSelected(id) {
        return this.selected.includes(id);
    },

    /** Moto só vê serviços de moto; carro só os de carro. Sem veículo escolhido: todos. */
    fits(s) {
        return !this.size || (this.size === 'moto') === Boolean(s.moto);
    },

    get visibleServices() {
        return this.services.filter((s) => this.fits(s));
    },

    /** Preço do serviço no porte escolhido; null = sob consulta. Sem porte: o menor. */
    priceOf(s) {
        if (!s.prices) return s.price;
        if (!this.size) return s.price;
        return s.prices[this.size] ?? null;
    },

    priceText(s) {
        const p = this.priceOf(s);
        if (p === null) return 'Sob consulta';
        return this.money(p);
    },

    /** Mostra "a partir de" enquanto o porte não foi escolhido. */
    fromPrice(s) {
        return !this.size && Boolean(s.prices) && new Set(Object.values(s.prices)).size > 1;
    },

    get sizeLabel() {
        return this.sizes[this.size]?.label ?? '';
    },

    toggle(id) {
        this.stepError = '';
        const s = this.services.find((x) => x.id === id);
        if (!this.isSelected(id) && s && this.priceOf(s) === null) {
            this.stepError = `${s.name} para ${this.sizeLabel.toLowerCase()} é sob consulta. Fale com a gente no WhatsApp.`;
            return;
        }
        this.selected = this.isSelected(id) ? this.selected.filter((s) => s !== id) : [...this.selected, id];
    },

    /** Vindo de um atalho do topo: marca o serviço e volta ao passo 1. */
    preselect(id, size) {
        const s = this.services.find((x) => x.id === id);
        if (s?.moto) this.size = 'moto';
        else if (this.size === 'moto') this.size = '';
        if (size && !this.size && !s?.moto) this.size = size;
        if (!this.isSelected(id)) this.selected = [...this.selected, id];
        this.stepError = '';
        this.step = 1;
    },

    get chosen() {
        return this.services.filter((s) => this.selected.includes(s.id));
    },

    get zone() {
        return this.pickup ? this.zones.find((z) => z.id === Number(this.zoneId)) ?? null : null;
    },

    get fee() {
        return this.zone?.fee ?? 0;
    },

    get total() {
        return this.chosen.reduce((sum, s) => sum + (this.priceOf(s) ?? 0), 0) + this.fee;
    },

    /** Tempo reservado na agenda (leva e traz soma uma folga). */
    get duration() {
        return this.chosen.reduce((sum, s) => sum + s.duration, 0) + (this.pickup ? this.pickupBuffer : 0);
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

    // --- Data e horário ---------------------------------------------------
    /** Dia pode ser escolhido: não passou, dentro do limite e a loja abre. */
    isPickable(d) {
        if (toIso(d) === toIso(this.today) && !this.todayHasTime) return false;
        return d >= this.today && d <= this.maxDate && Boolean(this.hours[d.getDay()]) && !this.closedDates[toIso(d)];
    },

    /**
     * Ainda cabe um serviço hoje? Mesma regra da agenda no servidor: o primeiro horário
     * depois da antecedência mínima precisa terminar até o fechamento.
     */
    get todayHasTime() {
        const window = this.hours[this.today.getDay()];
        if (!window) return false;
        const toMin = (hhmm) => Number(hhmm.slice(0, 2)) * 60 + Number(hhmm.slice(3, 5));
        const [open, close] = window.map(toMin);
        const step = config.slotInterval || 30;
        const now = (config.nowMinutes ?? 0) + (this.clock - loadedAt) / 60000;
        const earliest = Math.max(open, now + (config.minNotice ?? 0));
        const firstStart = open + Math.ceil((earliest - open) / step) * step;
        return firstStart + Math.max(this.duration, step) <= close;
    },

    dayInfo(d) {
        const iso = toIso(d);
        return {
            iso,
            num: d.getDate(),
            weekday: weekday.format(d).replace('.', ''),
            month: monthShort.format(d).replace('.', ''),
            today: iso === toIso(this.today),
            past: d < this.today,
            pickable: this.isPickable(d),
            reason: this.closedDates[iso] ?? '',
        };
    },

    /** Próximos dias em que a loja abre (para escolher o dia automaticamente). */
    get upcoming() {
        const days = [];
        for (let d = this.today; d <= this.maxDate && days.length < 14; d = addDays(d, 1)) {
            if (this.isPickable(d)) days.push(toIso(d));
        }
        return days;
    },

    /** Ao chegar no passo 2 sem data: marca o primeiro dia com horário livre. */
    async autoPickDate() {
        if (this.date || !this.selected.length) return;
        // Mantém o esqueleto de carregamento estável enquanto testa os dias.
        this.autoPicking = true;
        try {
            for (const iso of this.upcoming.slice(0, 7)) {
                this.weekStart = mondayOf(fromIso(iso));
                this.date = iso;
                this.time = '';
                await this.loadSlots();
                if (this.date !== iso) return; // a pessoa escolheu outro dia no meio
                if (!this.closed && this.availableCount > 0) break;
            }
        } finally {
            this.autoPicking = false;
        }
    },

    // Semana (segunda a domingo) ---------------------------------------------
    /** Centraliza o dia escolhido na faixa, rolando só na horizontal (sem mexer na página). */
    centerDay(strip, iso) {
        const day = strip?.querySelector(`[data-iso="${iso}"]`);
        if (!day || !strip.clientWidth) return;
        const s = strip.getBoundingClientRect();
        const b = day.getBoundingClientRect();
        strip.scrollTo({ left: strip.scrollLeft + b.left - s.left - (s.width - b.width) / 2, behavior: 'smooth' });
    },

    /** Celular: todos os dias de hoje até o limite, numa faixa para deslizar. */
    /** Horários separados em manhã e tarde, para a grade ficar mais fácil de ler. */
    get slotGroups() {
        return [
            ['Manhã', this.slots.filter((s) => s.time < '12:00')],
            ['Tarde', this.slots.filter((s) => s.time >= '12:00')],
        ].filter(([, list]) => list.length);
    },

    get stripDays() {
        const days = [];
        for (let d = this.today; d <= this.maxDate; d = addDays(d, 1)) days.push(this.dayInfo(d));
        return days;
    },

    get week() {
        return Array.from({ length: 7 }, (_, i) => this.dayInfo(addDays(this.weekStart, i)));
    },

    get weekLabel() {
        const end = addDays(this.weekStart, 6);
        if (toIso(this.weekStart) === toIso(mondayOf(this.today))) return 'Esta semana';
        if (toIso(this.weekStart) === toIso(addDays(mondayOf(this.today), 7))) return 'Próxima semana';
        return `${this.weekStart.getDate()} a ${monthDay.format(end).replace('.', '').replace(' de ', ' ')}`;
    },

    get weekRange() {
        const end = addDays(this.weekStart, 6);
        return `${this.weekStart.getDate()} a ${monthDay.format(end).replace('.', '').replace(' de ', ' ')}`;
    },

    get canPrevWeek() {
        return this.weekStart > mondayOf(this.today);
    },

    get canNextWeek() {
        return addDays(this.weekStart, 7) <= this.maxDate;
    },

    shiftWeek(n) {
        this.weekStart = addDays(this.weekStart, 7 * n);
    },

    // Calendário do mês ----------------------------------------------------------
    get calTitle() {
        return monthYear.format(this.calMonth);
    },

    /** Células do mês com segunda-feira como primeira coluna (null = vazio). */
    get calCells() {
        const y = this.calMonth.getFullYear();
        const m = this.calMonth.getMonth();
        const lead = (new Date(y, m, 1).getDay() + 6) % 7;
        const total = new Date(y, m + 1, 0).getDate();
        return [
            ...Array.from({ length: lead }, () => null),
            ...Array.from({ length: total }, (_, i) => this.dayInfo(new Date(y, m, i + 1))),
        ];
    },

    get canPrevMonth() {
        return this.calMonth > new Date(this.today.getFullYear(), this.today.getMonth(), 1);
    },

    get canNextMonth() {
        return this.calMonth < new Date(this.maxDate.getFullYear(), this.maxDate.getMonth(), 1);
    },

    shiftMonth(n) {
        this.calMonth = new Date(this.calMonth.getFullYear(), this.calMonth.getMonth() + n, 1);
    },

    toggleCalendar() {
        this.calOpen = !this.calOpen;
        if (this.calOpen) {
            const ref = this.date ? fromIso(this.date) : this.weekStart < this.today ? this.today : this.weekStart;
            this.calMonth = new Date(ref.getFullYear(), ref.getMonth(), 1);
        }
    },

    pickDate(iso) {
        const d = fromIso(iso);
        if (!this.isPickable(d)) return;
        this.weekStart = mondayOf(d);
        this.calOpen = false;
        if (this.date === iso) return;
        this.date = iso;
        this.time = '';
        this.loadSlots();
    },


    get paymentLabel() {
        return this.paymentMethods[this.paymentMethod] ?? '';
    },

    get dateShort() {
        if (!this.date) return '';
        const d = fromIso(this.date);
        const diff = Math.round((d - this.today) / 86400000);
        if (diff === 0) return 'Hoje';
        if (diff === 1) return 'Amanhã';
        return `${weekday.format(d).replace('.', '')} ${d.getDate()}`;
    },

    get dateLabel() {
        return this.date ? longDate.format(fromIso(this.date)) : '';
    },

    get availableCount() {
        return this.slots.filter((s) => s.available).length;
    },

    async loadSlots(keepTime = false) {
        if (!this.selected.length || !this.date) return;

        this.loadingSlots = true;
        this.slotsError = '';

        const params = new URLSearchParams({ date: this.date });
        this.selected.forEach((id) => params.append('services[]', id));
        if (this.pickup) params.append('pickup', 1);

        try {
            const res = await fetch(`${config.availabilityUrl}?${params}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error();
            const data = await res.json();

            this.slots = data.slots;
            this.closed = data.closed;
            this.closedReason = data.reason ?? '';

            const stillFree = this.slots.some((s) => s.time === this.time && s.available);
            if (!keepTime || !stillFree) this.time = stillFree ? this.time : '';
        } catch {
            this.slots = [];
            this.slotsError = 'Não foi possível carregar os horários. Tente de novo.';
        } finally {
            this.loadingSlots = false;
        }
    },

    // --- Máscaras ---------------------------------------------------------
    maskPhone() {
        const d = this.phone.replace(/\D/g, '').slice(0, 11);
        if (d.length <= 2) this.phone = d.length ? `(${d}` : '';
        else if (d.length <= 6) this.phone = `(${d.slice(0, 2)}) ${d.slice(2)}`;
        else if (d.length <= 10) this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
        else this.phone = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    },

    maskPlate() {
        const p = this.plate.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 7);
        this.plate = p.length > 3 && /^\d$/.test(p[4] ?? '') ? `${p.slice(0, 3)}-${p.slice(3)}` : p;
    },

    // --- Navegação ----------------------------------------------------------
    next() {
        this.stepError = '';

        if (this.step === 1 && !this.size) {
            this.stepError = 'Escolha o porte do carro.';
            return;
        }

        if (this.step === 1 && !this.selected.length) {
            this.stepError = 'Escolha pelo menos um serviço para continuar.';
            return;
        }

        if (this.step === 1 && this.pickup && !this.zone) {
            this.stepError = 'Escolha o bairro para o leva e traz.';
            return;
        }

        if (this.step === 2 && !this.time) {
            this.stepError = 'Escolha a data e um horário disponível.';
            return;
        }

        if (this.step === 1 && this.date) this.loadSlots(true);

        this.step++;
        this.scrollTop();
        if (this.step === 2) this.autoPickDate();
    },

    back() {
        this.stepError = '';
        this.step--;
        this.scrollTop();
    },

    goTo(step) {
        if (step < this.step) {
            this.step = step;
            this.scrollTop();
        }
    },

    scrollTop() {
        this.$nextTick(() => {
            // No celular a barra de passos fica presa no topo: rola até o começo do formulário, descontando cabeçalho e barra.
            const mobile = !window.matchMedia('(min-width: 40rem)').matches;
            const target = mobile ? this.$refs.form : this.$refs.top;
            if (!target) return;
            const offset = mobile ? 64 + (this.$refs.top?.offsetHeight ?? 0) + 8 : 96;
            window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
        });
    },

    get phoneError() {
        return phoneHint(this.phone, this.phoneTouched);
    },

    submit(event) {
        if (!this.selected.length || !this.time) {
            event.preventDefault();
            this.step = !this.selected.length ? 1 : 2;
            return;
        }
        if (phoneProblem(this.phone)) {
            event.preventDefault();
            this.phoneTouched = true;
            this.$nextTick(() => document.getElementById('phone')?.focus());
            return;
        }
        if (!this.paymentMethod) {
            event.preventDefault();
            this.paymentError = true;
            this.$nextTick(() => document.getElementById('pagamento-escolha')?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
            return;
        }
        this.submitting = true;
    },
});
