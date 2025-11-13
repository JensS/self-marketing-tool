import './bootstrap';
import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';

// Register Chart.js components
Chart.register(...registerables);

// Make Alpine and Chart available globally
window.Alpine = Alpine;
window.Chart = Chart;

// Start Alpine
Alpine.start();
