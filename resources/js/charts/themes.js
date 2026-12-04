import Chart from 'chart.js/auto';

export const COLORS = {
    text: '#888f95',
    primary: '#605dd0',
    primaryHover: '#6c69d3',
    secondary: '#526268',
    secondaryHover: '#5a6c72',
    lineColor: '#6c7276',
};

export const formatToYen = (value) =>
    new Intl.NumberFormat('ja-JP', {
        style: 'currency',
        currency: 'JPY',
    }).format(value);

// デフォルトのカラー指定
Chart.defaults.color = COLORS.text;

export { Chart };
