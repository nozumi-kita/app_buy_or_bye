import { Chart, COLORS, formatToYen } from './themes.js';

export const initChartAvoided = () => {
    const root = document.getElementById('chart-avoided');
    if (!root) return;

    const labels = JSON.parse(root.dataset.labels);
    const values = JSON.parse(root.dataset.values);
    const canvas = root.querySelector('canvas');

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: '見送り金額',
                    data: values,
                    backgroundColor: COLORS.primary,
                    hoverBackgroundColor: COLORS.primaryHover,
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
};
