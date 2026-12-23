/**
 * Dia e horário: a parte comum de marcar e remarcar. Quem usa informa o endereço da consulta em slotsUrl(), que devolve
 * null enquanto falta alguma escolha.
 */
export default function slotPicker({ days, startsAt }) {
    const [date, time] = (startsAt ?? '').split(' ');

    return {
        days,
        date: days.some((day) => day.date === date) ? date : '',
        time: time ?? '',
        slots: [],
        status: 'idle', // idle | loading | ready | failed
        request: null,

        get startsAt() {
            return this.date && this.time ? `${this.date} ${this.time}` : '';
        },

        get day() {
            return this.days.find((day) => day.date === this.date);
        },

        get when() {
            if (!this.day) return 'A escolher';
            // \u00a0: espaço que não quebra a linha entre "às" e a hora.
            return this.time ? `${this.day.label}, às\u00a0${this.time}` : this.day.label;
        },

        async loadSlots() {
            // A resposta de uma escolha antiga não pode aparecer por cima da atual.
            this.request?.abort();

            const url = this.slotsUrl();
            if (!url) {
                this.slots = [];
                this.status = 'idle';
                return;
            }

            const request = new AbortController();
            this.request = request;
            this.status = 'loading';

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const { slots } = await response.json();
                this.slots = slots;
                this.status = 'ready';
                if (!slots.includes(this.time)) this.time = '';
            } catch {
                if (request.signal.aborted) return;
                this.slots = [];
                this.time = '';
                this.status = 'failed';
            }
        },
    };
}

/** Junta componentes sem perder os getters, que o spread ({...a}) transformaria em valores fixos. */
export const compose = (...parts) =>
    parts.reduce((all, part) => Object.defineProperties(all, Object.getOwnPropertyDescriptors(part)), {});
