import { Chart, COLORS, formatToYen } from './themes.js';

export const initChart = (root, { color, hoverColor }) => {
    if (!root) return;

    const VISIBLE_MONTHS = 6;

    const titles = JSON.parse(root.dataset.titles);
    const labels = JSON.parse(root.dataset.labels);
    const values = JSON.parse(root.dataset.values);

    const canvas = root.querySelector('canvas');
    const prev = root.querySelector('[data-prev]');
    const next = root.querySelector('[data-next]');
    const period = root.querySelector('[data-period]');

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                {
                    data: [],
                    backgroundColor: color,
                    hoverBackgroundColor: hoverColor,
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                },
                y: {
                    suggestedMax: 10000,
                    ticks: {
                        maxTicksLimit: 8,
                    },
                    grid: { display: false },
                    border: { display: false },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    displayColors: false,
                    borderWidth: 1,
                    borderColor: COLORS.lineColor,
                    callbacks: {
                        label: (context) => formatToYen(context.parsed.y),
                    },
                },
            },
            animation: false,
        },
    });

    let end = labels.length;

    const render = () => {
        const start = end - VISIBLE_MONTHS;
        chart.data.labels = labels.slice(start, end);
        chart.data.datasets[0].data = values.slice(start, end);
        chart.update();

        period.textContent = `${titles[start]}~${titles[end - 1]}`;
        prev.disabled = start <= 0;
        next.disabled = end >= labels.length;
    };

    prev.addEventListener('click', () => {
        end = Math.max(VISIBLE_MONTHS, end - VISIBLE_MONTHS);
        render();
    });

    next.addEventListener('click', () => {
        end = Math.min(labels.length, end + VISIBLE_MONTHS);
        render();
    });

    render();
};
