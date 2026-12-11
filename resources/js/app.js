import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import intersect from '@alpinejs/intersect';
import booking from './booking';
import reviewCarousel from './review-carousel';
import sectionNav from './section-nav';
import { adminBooking, slotPicker } from './admin-booking';

Alpine.plugin(collapse);
Alpine.plugin(intersect);

// Estado de tela compartilhado (barras fixas do celular).
Alpine.store('ui', { bookingVisible: false });

Alpine.data('booking', booking);
Alpine.data('reviewCarousel', reviewCarousel);
Alpine.data('sectionNav', sectionNav);
Alpine.data('adminBooking', adminBooking);
Alpine.data('slotPicker', slotPicker);

window.Alpine = Alpine;
Alpine.start();
