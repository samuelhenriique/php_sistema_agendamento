import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import intersect from '@alpinejs/intersect';
import booking from './agendamento';
import reviewCarousel from './carrossel-avaliacoes';
import sectionNav from './navegacao-secoes';
import { adminBooking, slotPicker } from './painel-agendamento';
import { adminQuote, shareQuote } from './painel-orcamento';
import adminApp, { registerAdminWorker } from './painel-app';
import { initAdminTouch } from './painel-toque';
import { initConfirmar } from './confirmar';
import { initAnimacoes } from './animacoes';

Alpine.plugin(collapse);
Alpine.plugin(intersect);

// Estado de tela compartilhado (barras fixas do celular).
Alpine.store('ui', { bookingVisible: false });

Alpine.data('booking', booking);
Alpine.data('reviewCarousel', reviewCarousel);
Alpine.data('sectionNav', sectionNav);
Alpine.data('adminBooking', adminBooking);
Alpine.data('slotPicker', slotPicker);
Alpine.data('adminApp', adminApp);
Alpine.data('adminQuote', adminQuote);
Alpine.data('shareQuote', shareQuote);

if (location.pathname.startsWith('/admin') && document.querySelector('link[rel=manifest]')) {
    registerAdminWorker();
}

initConfirmar();

if (!document.body?.classList.contains('admin-ui')) {
    // Só no site do cliente: o painel fica sem animações de rolagem.
    document.addEventListener('DOMContentLoaded', initAnimacoes);
}

if (document.body?.classList.contains('admin-ui')) {
    initAdminTouch();
}

window.Alpine = Alpine;
Alpine.start();
