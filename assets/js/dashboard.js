/**
 * Gráficos del dashboard (Chart.js). Los datos los inyecta PHP en window.DASHBOARD.
 */
(() => {
    'use strict';
    if (!window.Chart || !window.DASHBOARD) return;

    const { dias, categorias } = window.DASHBOARD;
    const css = getComputedStyle(document.documentElement);
    const color = (v) => css.getPropertyValue(v).trim();

    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.color = color('--text-muted');

    new Chart(document.getElementById('chartMovimientos'), {
        type: 'bar',
        data: {
            labels: dias.map((d) => d.dia),
            datasets: [
                { label: 'Entradas', data: dias.map((d) => d.entradas), backgroundColor: color('--success'), borderRadius: 4 },
                { label: 'Salidas',  data: dias.map((d) => d.salidas),  backgroundColor: color('--danger'),  borderRadius: 4 },
            ],
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, grid: { color: color('--border') } }, x: { grid: { display: false } } },
        },
    });

    const formato = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 });
    new Chart(document.getElementById('chartCategorias'), {
        type: 'doughnut',
        data: {
            labels: categorias.map((c) => c.categoria),
            datasets: [{
                data: categorias.map((c) => Number(c.valor)),
                backgroundColor: ['#4f46e5', '#0ea5e9', '#f59e0b', '#10b981', '#ec4899', '#64748b'],
                borderWidth: 0,
            }],
        },
        options: {
            responsive: true,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: (ctx) => ` ${ctx.label}: ${formato.format(ctx.parsed)}` } },
            },
        },
    });
})();
