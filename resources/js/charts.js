// Gráficas del tablero con Chart.js: leen su configuración de data-chart y toman los colores del tema activo.
import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Filler, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip);

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const number = (value) => (value === null || value === undefined ? '—' : Number(value).toLocaleString(document.documentElement.lang || undefined));
const defaultColors = ['--bs-primary', '--bs-info', '--bs-success', '--bs-warning', '--bs-danger', '--bs-secondary'];
const withAlpha = (color, percent) => `color-mix(in srgb, ${color} ${percent}%, transparent)`;

// Total en el centro de la dona.
const centerTotal = {
    id: 'centerTotal',
    afterDraw(chart, args, options) {
        if (!options.label) {
            return;
        }

        const { ctx, chartArea: { left, right, top, bottom } } = chart;
        const x = (left + right) / 2;
        const y = (top + bottom) / 2;
        const total = chart.data.datasets[0].data.reduce((sum, value) => sum + value, 0);

        ctx.save();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = css('--bs-body-color');
        ctx.font = `600 1.75rem ${getComputedStyle(document.body).fontFamily}`;
        ctx.fillText(number(total), x, y - 8);
        ctx.fillStyle = css('--bs-secondary-color');
        ctx.font = `0.8rem ${getComputedStyle(document.body).fontFamily}`;
        ctx.fillText(options.label, x, y + 16);
        ctx.restore();
    },
};

// Valor al final de cada barra horizontal.
const barValues = {
    id: 'barValues',
    afterDatasetsDraw(chart, args, options) {
        const { ctx } = chart;

        ctx.save();
        ctx.fillStyle = css('--bs-body-color');
        ctx.font = `600 0.8rem ${getComputedStyle(document.body).fontFamily}`;
        ctx.textBaseline = 'middle';
        chart.getDatasetMeta(0).data.forEach((bar, index) => ctx.fillText(`${number(chart.data.datasets[0].data[index])}${options.unit ? ` ${options.unit}` : ''}`, bar.x + 8, bar.y));
        ctx.restore();
    },
};

const tooltip = (unit = '') => ({
    backgroundColor: css('--bs-body-bg'),
    titleColor: css('--bs-body-color'),
    bodyColor: css('--bs-body-color'),
    borderColor: css('--bs-border-color'),
    borderWidth: 1,
    padding: 10,
    cornerRadius: 10,
    usePointStyle: true,
    boxPadding: 4,
    callbacks: { label: (item) => ` ${item.label !== undefined && item.chart.config.type === 'doughnut' ? `${item.label}: ` : ''}${number(item.parsed.y ?? item.parsed.x ?? item.parsed)}${unit ? ` ${unit}` : ''}` },
});

const build = (config) => {
    const colors = (config.colors ?? defaultColors).map(css);
    const surface = css('--brand-surface') || css('--bs-body-bg');
    const text = css('--bs-secondary-color');
    const grid = css('--bs-border-color');
    const base = { responsive: true, maintainAspectRatio: false, animation: { duration: 700, easing: 'easeOutQuart' }, font: { family: getComputedStyle(document.body).fontFamily } };

    if (config.type === 'donut') {
        return {
            type: 'doughnut',
            data: { labels: config.labels, datasets: [{ data: config.series, backgroundColor: config.series.map((value, index) => colors[index % colors.length]), borderColor: surface, borderWidth: 3, borderRadius: 6, hoverOffset: 6 }] },
            options: { ...base, cutout: '72%', plugins: { legend: { position: 'bottom', labels: { color: css('--bs-body-color'), usePointStyle: true, pointStyle: 'circle', padding: 14 } }, tooltip: tooltip(), centerTotal: { label: config.totalLabel } } },
            plugins: [centerTotal],
        };
    }

    if (config.type === 'bar') {
        return {
            type: 'bar',
            data: { labels: config.labels, datasets: [{ label: config.name, data: config.series, backgroundColor: config.series.map((value, index) => colors[index % colors.length]), borderRadius: 8, borderSkipped: false, barThickness: 22 }] },
            options: {
                ...base,
                indexAxis: 'y',
                layout: { padding: { right: 56 } },
                plugins: { legend: { display: false }, tooltip: tooltip(config.unit), barValues: { unit: config.unit } },
                scales: { x: { display: false, beginAtZero: true }, y: { grid: { display: false }, border: { display: false }, ticks: { color: css('--bs-body-color') } } },
            },
            plugins: [barValues],
        };
    }

    return {
        type: 'line',
        data: {
            labels: config.labels,
            datasets: config.series.map((serie, index) => ({
                label: serie.name,
                data: serie.data,
                borderColor: colors[index % colors.length],
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                backgroundColor: ({ chart }) => {
                    const { ctx, chartArea } = chart;

                    if (!chartArea) {
                        return withAlpha(colors[index % colors.length], 20);
                    }

                    const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, withAlpha(colors[index % colors.length], 40));
                    gradient.addColorStop(1, withAlpha(colors[index % colors.length], 2));

                    return gradient;
                },
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: surface,
                pointBorderColor: colors[index % colors.length],
                pointBorderWidth: 2,
            })),
        },
        options: {
            ...base,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: tooltip() },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { color: text } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: grid, borderDash: [4, 4] }, ticks: { color: text, maxTicksLimit: 5, callback: number } },
            },
        },
    };
};

export const initCharts = (elements) => {
    const items = [...elements].map((element) => {
        const config = JSON.parse(element.dataset.chart);
        const canvas = document.createElement('canvas');

        element.style.position = 'relative';
        element.style.height = `${config.height}px`;
        element.appendChild(canvas);

        return { element, canvas, config, chart: new Chart(canvas, build(config)) };
    });

    // Al cambiar de tema se vuelven a pintar con los colores nuevos.
    new MutationObserver(() => items.forEach((item) => {
        item.chart.destroy();
        item.chart = new Chart(item.canvas, build(item.config));
    })).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
};
