import slotPicker, { compose } from './slot-picker';

export default ({ days, url, startsAt, open }) =>
    compose(slotPicker({ days, startsAt }), {
        open,

        init() {
            this.$watch('date', () => this.loadSlots());
            this.loadSlots();
        },

        slotsUrl() {
            return this.date ? `${url}?${new URLSearchParams({ date: this.date })}` : null;
        },
    });
