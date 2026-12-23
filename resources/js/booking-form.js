import slotPicker, { compose } from './slot-picker';

const money = (cents) =>
    `R$ ${(cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: cents % 100 ? 2 : 0 })}`;

const duration = (minutes) => {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (!hours) return `${rest} min`;
    return rest ? `${hours}h${String(rest).padStart(2, '0')}` : `${hours}h`;
};

export default ({ catalog, days, url, old }) =>
    compose(slotPicker({ days, startsAt: old.starts_at }), {
        services: (old.services ?? []).map(String),
        professional: String(old.professional_id ?? ''),
        professionalName: '',
        errors: {},

        init() {
            this.syncProfessionalName();
            this.$watch('startsAt', (value) => value && this.clearError('starts_at'));
            this.$watch('services', () => {
                if (this.services.length) this.clearError('services');
                // Trocou os serviços e a escolhida não faz todos: volta para "quem estiver livre".
                if (this.professional && !this.canDoAll(this.professional)) this.professional = '';
                this.loadSlots();
            });
            this.$watch('professional', () => {
                this.syncProfessionalName();
                this.loadSlots();
            });
            this.$watch('date', () => this.loadSlots());
            this.loadSlots();
        },

        get chosen() {
            return catalog.filter((service) => this.services.includes(String(service.id)));
        },

        get names() {
            return this.chosen.map((service) => service.name).join(', ') || 'Nenhum ainda';
        },

        get totalMinutes() {
            return this.chosen.reduce((sum, service) => sum + service.minutes, 0);
        },

        get duration() {
            return this.totalMinutes ? duration(this.totalMinutes) : '-';
        },

        get total() {
            const cents = this.chosen.reduce((sum, service) => sum + service.cents, 0);
            return (this.chosen.some((service) => service.from) ? 'a partir de ' : '') + money(cents);
        },

        /** Alguém da equipe faz tudo o que foi escolhido? */
        get someoneCan() {
            return [...new Set(catalog.flatMap((service) => service.professionals))].some((id) => this.canDoAll(id));
        },

        /** Vazio (e não undefined) apaga também a mensagem que veio do servidor: veja field-error.blade.php. */
        clearError(field) {
            this.errors[field] = '';
        },

        canDoAll(id) {
            return this.chosen.every((service) => service.professionals.includes(Number(id)));
        },

        syncProfessionalName() {
            const input = this.$root.querySelector(`input[name=professional_id][value="${this.professional}"]`);
            this.professionalName = input?.dataset.name ?? '';
        },

        slotsUrl() {
            if (!this.services.length || !this.date || !this.someoneCan) return null;

            const query = new URLSearchParams({ date: this.date });
            this.services.forEach((id) => query.append('services[]', id));
            if (this.professional) query.set('professional_id', this.professional);
            return `${url}?${query}`;
        },

        // Confere antes de enviar, para a pessoa não perder tempo. Quem decide é o servidor.
        submit(event) {
            const form = event.target;
            this.errors = { services: '', professional_id: '', starts_at: '', client_name: '', client_phone: '' };
            if (!this.services.length) this.errors.services = 'Escolha pelo menos um serviço.';
            if (!this.startsAt) this.errors.starts_at = 'Escolha um dia e um horário.';
            if (form.client_name.value.trim().length < 2) this.errors.client_name = 'Digite o seu nome.';
            if (!/^\d{10,11}$/.test(form.client_phone.value.replace(/\D/g, ''))) {
                this.errors.client_phone = 'Digite o celular com DDD, por exemplo (11) 90000-0000.';
            }

            const first = Object.keys(this.errors).find((field) => this.errors[field]);
            if (!first) return;

            event.preventDefault();
            this.$root.querySelector(`[data-field="${first}"]`)?.scrollIntoView({ block: 'center' });
            this.$root.querySelector(`[data-field="${first}"] input:not([type=hidden])`)?.focus({ preventScroll: true });
        },
    });
