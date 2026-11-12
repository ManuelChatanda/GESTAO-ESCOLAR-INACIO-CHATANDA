import './bootstrap';

import Alpine from 'alpinejs';
import * as bootstrap from 'bootstrap';
import { OverlayScrollbars } from 'overlayscrollbars';

window.Alpine = Alpine;
window.bootstrap = bootstrap;
window.OverlayScrollbarsGlobal = { OverlayScrollbars };

Alpine.start();
