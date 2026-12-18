(function () {
    'use strict';

    if (!window.Chart) {
        console.error('Chart.js is not available; dashboard charts were not rendered.');
        return;
    }

    var chartContainer = document.querySelector('[data-chart-data]');
    if (!chartContainer) {
        return;
    }

    var data = JSON.parse(chartContainer.dataset.chartData);
    var cream = '#FCF1D0';
    var muted = 'rgba(252, 241, 208, .5)';
    var grid = 'rgba(252, 241, 208, .08)';
    var palette = ['#7CA7FF', '#A885F7', '#3FB68B', '#F2B84B', '#E98272', '#58C5D8'];

    Chart.defaults.color = muted;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 10;

    var movementCanvas = document.getElementById('movementChart');
    if (movementCanvas) {
        new Chart(movementCanvas, {
            type: 'bar',
            data: {
                labels: data.months,
                datasets: [
                    {
                        label: 'Entrées',
                        data: data.entries,
                        backgroundColor: 'rgba(63, 182, 139, .72)',
                        borderRadius: 5,
                        maxBarThickness: 25
                    },
                    {
                        label: 'Sorties',
                        data: data.exits,
                        backgroundColor: 'rgba(229, 72, 77, .67)',
                        borderRadius: 5,
                        maxBarThickness: 25
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                animation: { duration: 900 },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, padding: 18 } },
                    tooltip: { backgroundColor: '#010736', titleColor: cream, bodyColor: cream, borderColor: '#22396F', borderWidth: 1 }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0 } }
                }
            }
        });
    }

    var categoryCanvas = document.getElementById('categoryChart');
    if (categoryCanvas) {
        new Chart(categoryCanvas, {
            type: 'doughnut',
            data: {
                labels: data.categories,
                datasets: [{
                    data: data.category_quantities,
                    backgroundColor: palette,
                    borderColor: '#0D1C42',
                    borderWidth: 3,
                    hoverOffset: 7
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutout: '67%',
                animation: { animateRotate: true, duration: 900 },
                plugins: {
                    legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 7, padding: 12 } },
                    tooltip: { backgroundColor: '#010736', titleColor: cream, bodyColor: cream, borderColor: '#22396F', borderWidth: 1 }
                }
            }
        });
    }

    var outgoingCanvas = document.getElementById('outgoingChart');
    if (outgoingCanvas) {
        new Chart(outgoingCanvas, {
            type: 'bar',
            data: {
                labels: data.top_products,
                datasets: [{
                    label: 'Quantité sortie',
                    data: data.top_quantities,
                    backgroundColor: 'rgba(124, 167, 255, .72)',
                    borderRadius: 5,
                    maxBarThickness: 24
                }]
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                animation: { duration: 850 },
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#010736', titleColor: cream, bodyColor: cream, borderColor: '#22396F', borderWidth: 1 }
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0 } },
                    y: { grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    document.querySelectorAll('.tp-counter').forEach(function (element) {
        var target = Number(element.dataset.count);
        var startTime = 0;
        var duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 650;

        function animate(timestamp) {
            if (!startTime) {
                startTime = timestamp;
            }
            var progress = duration === 0 ? 1 : Math.min((timestamp - startTime) / duration, 1);
            element.textContent = Math.round(target * progress).toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(animate);
            }
        }

        window.requestAnimationFrame(animate);
    });
})();
