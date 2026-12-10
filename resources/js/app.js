import './bootstrap';
import Alpine from 'alpinejs';
import { initSelectedStatus } from './selected_status.js';
import { initChart } from './charts/monthly_chart.js';
import { COLORS } from './charts/themes.js';

window.Alpine = Alpine;

Alpine.start();

initSelectedStatus();
initChart(document.getElementById('chart-avoided'), {
    color: COLORS.primary,
    hoverColor: COLORS.primaryHover,
});
initChart(document.getElementById('chart-purchased'), {
    color: COLORS.secondary,
    hoverColor: COLORS.secondaryHover,
});
