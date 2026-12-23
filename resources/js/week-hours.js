/** Expediente da semana no cadastro da equipe. `days` vem do servidor: { 2: { open, periods: [{ starts_at, ends_at }, ...] } } */
export default (days) => ({
    days,

    others(from) {
        return Object.keys(this.days).filter((day) => Number(day) !== from && this.days[day].open);
    },

    /** Só oferece a cópia quando ela mudaria alguma coisa. */
    canCopy(from) {
        const { periods } = this.days[from];
        const same = (day) => JSON.stringify(this.days[day].periods) === JSON.stringify(periods);

        return Boolean(periods[0].starts_at && periods[0].ends_at) && !this.others(from).every(same);
    },

    copy(from) {
        this.others(from).forEach((day) => {
            this.days[day].periods = this.days[from].periods.map((period) => ({ ...period }));
        });
    },
});
