(() => {
    const canvases = document.querySelectorAll('[data-dashboard-chart]');
    if (!canvases.length) return;

    if (!window.Chart) {
        console.error('Chart.js is unavailable; dashboard charts could not be rendered.');
        canvases.forEach((canvas) => {
            const message = document.createElement('p');
            message.className = 'dashboard-empty';
            message.textContent = 'Les graphiques ne sont pas disponibles pour le moment.';
            canvas.closest('.admin-chart-frame')?.replaceWith(message);
        });
        return;
    }

    const colors = ['#39734d', '#a8bd79', '#d2a35c', '#668da0', '#b77660', '#8b79a6', '#66816f', '#c4c779'];

    canvases.forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.chartConfig);
        const circular = config.type === 'pie' || config.type === 'doughnut';
        const horizontalBars = config.type === 'bar';
        const datasets = [{
            label: config.label,
            data: config.values,
            backgroundColor: circular
                ? colors
                : horizontalBars
                    ? colors[0]
                    : config.fill
                        ? 'rgba(57, 115, 77, 0.14)'
                        : 'rgba(57, 115, 77, 0.82)',
            borderColor: circular ? '#ffffff' : colors[0],
            borderWidth: circular ? 2 : 2,
            borderRadius: horizontalBars ? 6 : 0,
            borderSkipped: false,
            fill: config.fill,
            tension: 0.32,
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBackgroundColor: '#ffffff',
            pointBorderColor: colors[0],
        }];

        new window.Chart(canvas, {
            type: config.type,
            data: { labels: config.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: horizontalBars ? 'y' : 'x',
                animation: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: {
                        display: circular,
                        position: 'bottom',
                        labels: {
                            color: '#526456',
                            boxWidth: 10,
                            boxHeight: 10,
                            padding: 14,
                            usePointStyle: true,
                            font: { size: 10 },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#193d2b',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label(context) {
                                const value = Number(context.raw || 0);
                                const formatted = new Intl.NumberFormat('fr-FR', {
                                    maximumFractionDigits: 0,
                                }).format(value);
                                return `${context.label ? `${context.label} : ` : ''}${formatted}${config.currency ? ' XOF' : ''}`;
                            },
                        },
                    },
                },
                scales: circular ? {} : {
                    x: {
                        beginAtZero: horizontalBars,
                        grid: { display: horizontalBars, color: 'rgba(95, 119, 98, 0.1)' },
                        ticks: {
                            color: '#7a887c',
                            font: { size: 9 },
                            maxRotation: 0,
                            autoSkip: true,
                            callback(value) {
                                if (horizontalBars) {
                                    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(value));
                                }
                                return config.labels[Number(value)] || value;
                            },
                        },
                    },
                    y: {
                        beginAtZero: !horizontalBars,
                        grid: { display: !horizontalBars, color: 'rgba(95, 119, 98, 0.1)' },
                        ticks: {
                            color: '#7a887c',
                            precision: 0,
                            font: { size: 9 },
                            callback(value, index) {
                                if (horizontalBars) {
                                    const label = config.labels[index] || value;
                                    return label.length > 24 ? `${label.slice(0, 21)}…` : label;
                                }
                                const formatted = new Intl.NumberFormat('fr-FR', {
                                    maximumFractionDigits: 0,
                                }).format(Number(value));
                                return config.currency ? `${formatted} XOF` : formatted;
                            },
                        },
                    },
                },
                cutout: config.type === 'doughnut' ? '66%' : undefined,
            },
        });
    });

    const form = document.querySelector('[data-period-form]');
    if (!form) return;

    const period = form.querySelector('[name="periode"]');
    const dateInputs = form.querySelectorAll('[name="date_debut"], [name="date_fin"]');
    const submit = form.querySelector('[data-period-submit]');
    const status = form.querySelector('[data-period-status]');
    const syncDateInputs = () => {
        const custom = period?.value === 'personnalise';
        dateInputs.forEach((input) => {
            input.disabled = !custom;
            input.required = Boolean(custom);
        });
    };
    const resetLoading = () => {
        if (submit) {
            submit.disabled = false;
            submit.setAttribute('aria-busy', 'false');
        }
        if (status) status.textContent = '';
    };

    syncDateInputs();
    period?.addEventListener('change', syncDateInputs);
    form.addEventListener('submit', () => {
        if (submit) {
            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');
        }
        if (status) status.textContent = 'Mise à jour des indicateurs…';
    });
    window.addEventListener('pageshow', resetLoading);
})();
