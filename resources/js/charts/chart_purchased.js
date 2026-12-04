import { Chart, COLORS, formatToYen } from './themes.js';

export const initChartPurchased = () => {
    const root = document.getElementById('chart-purchased');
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
                    label: '購入済金額',
                    data: values,
                    backgroundColor: COLORS.secondary,
                    hoverBackgroundColor: COLORS.secondaryHover,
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
