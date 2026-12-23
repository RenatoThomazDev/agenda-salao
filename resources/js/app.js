import './bootstrap';
import bookingForm from './booking-form';
import rescheduleForm from './reschedule-form';
import weekHours from './week-hours';

const { Alpine } = window;

Alpine.data('bookingForm', bookingForm);
Alpine.data('rescheduleForm', rescheduleForm);
Alpine.data('weekHours', weekHours);
// Agenda do painel. Depois de uma ação, o endereço traz #agendamento-12: abre a coluna dele, que no celular pode estar
// escondida, e só então rola até lá.
Alpine.data('agenda', (first) => ({
    active: first,
    init() {
        const target = document.getElementById(location.hash.slice(1));
        const column = target?.closest('[data-professional]');
        if (!column) return;

        this.active = column.dataset.professional;
        this.$nextTick(() => target.scrollIntoView({ block: 'center' }));
    },
}));
Alpine.data('themeToggle', () => ({
    toggle() {
        const root = document.documentElement;
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem('tema', root.dataset.theme);
        } catch {
            // Navegador sem armazenamento: a escolha vale só nesta página.
        }
    },
}));

// "Voltar ao portfólio": devolve a página de onde a pessoa saiu e o tema em uso, guardados pelo script do layout.
document.querySelector('[data-portfolio]')?.addEventListener('click', ({ currentTarget: link }) => {
    const url = new URL(link.href);
    const back = new URLSearchParams({ de: 'agenda' });
    if (link.dataset.portfolio) back.set(link.dataset.portfolio, '1');
    try {
        url.pathname = sessionStorage.getItem('volta') ?? '/';
        const theme = localStorage.getItem('tema');
        if (theme) back.set('tema', theme);
    } catch {
        // Navegador sem armazenamento: volta para a página inicial do portfólio.
    }
    url.hash = back;
    link.href = url;
});

Alpine.start();
