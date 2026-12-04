import './bootstrap';
import Alpine from 'alpinejs';
import { initSelectedStatus } from './selected_status.js';
import { initChartAvoided } from './charts/chart_avoided.js';
import { initChartPurchased } from './charts/chart_purchased.js';

window.Alpine = Alpine;

Alpine.start();

initSelectedStatus();
initChartAvoided();
initChartPurchased();
