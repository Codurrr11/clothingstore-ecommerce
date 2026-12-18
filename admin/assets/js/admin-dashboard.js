/**
 * RK ADMIN — EXECUTIVE DASHBOARD JAVASCRIPT CONTROLLER
 *
 * Drives real-time business chart rendering with dynamic metric switching
 * (Revenue Trajectory, Category Weave Distribution, and Order Status Funnel),
 * and tab switching across operative panes.
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        /* ==================================================================
           1. OPERATIVE ACTION TABS SWITCHER
           ================================================================== */
        var tabButtons = document.querySelectorAll('[data-oper-tab]');
        var tabPanes   = document.querySelectorAll('.admin-oper-pane');

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-oper-tab');

                tabButtons.forEach(function (b) {
                    b.classList.remove('is-active');
                    b.setAttribute('aria-selected', 'false');
                });
                btn.classList.add('is-active');
                btn.setAttribute('aria-selected', 'true');

                tabPanes.forEach(function (pane) {
                    pane.classList.remove('is-active');
                });

                var activePane = document.getElementById('operPane-' + targetId);
                if (activePane) {
                    activePane.classList.add('is-active');
                }
            });
        });

        /* ==================================================================
           2. INTERACTIVE ANALYTICS CHART CONTROLLER (Chart.js)
           ================================================================== */
        var chartCanvas = document.getElementById('adminAnalyticsChart');
        if (!chartCanvas || typeof Chart === 'undefined') {
            return;
        }

        var rawData = {};
        try {
            rawData = JSON.parse(chartCanvas.getAttribute('data-chart-payload') || '{}');
        } catch (e) {
            rawData = {};
        }

        var ctx = chartCanvas.getContext('2d');
        var activeChart = null;

        // Color palettes
        var EMERALD       = '#059669';
        var EMERALD_BG    = 'rgba(5, 150, 105, 0.12)';
        var GOLD          = '#d97706';
        var SLATE_GRID    = 'rgba(226, 232, 240, 0.8)';
        var LABEL_COLOR   = '#64748b';

        // 1. Revenue Trajectory Config
        function getRevenueConfig() {
            var revData = rawData.revenue || { labels: ['No Orders'], values: [0] };
            return {
                type: 'line',
                data: {
                    labels: revData.labels,
                    datasets: [{
                        label: 'Order Revenue (₹)',
                        data: revData.values,
                        borderColor: EMERALD,
                        backgroundColor: EMERALD_BG,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: EMERALD,
                        pointBorderWidth: 2,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleFont: { size: 12, weight: 'bold' },
                            bodyFont: { size: 12 },
                            padding: 10,
                            cornerRadius: 6,
                            callbacks: {
                                label: function (context) {
                                    var val = context.raw || 0;
                                    return ' Revenue: ₹' + Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2 });
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: LABEL_COLOR, font: { size: 11 } }
                        },
                        y: {
                            grid: { color: SLATE_GRID },
                            ticks: {
                                color: LABEL_COLOR,
                                font: { size: 11 },
                                callback: function (value) {
                                    return '₹' + Number(value).toLocaleString('en-IN');
                                }
                            }
                        }
                    }
                }
            };
        }

        // 2. Category Weave Distribution Config
        function getCategoryConfig() {
            var catData = rawData.categories || { labels: [], values: [] };
            return {
                type: 'bar',
                data: {
                    labels: catData.labels,
                    datasets: [{
                        label: 'Products in Catalog',
                        data: catData.values,
                        backgroundColor: [
                            '#059669', '#0284c7', '#7c3aed', '#d97706',
                            '#e11d48', '#475569', '#0d9488', '#ea580c'
                        ],
                        borderRadius: 5,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 6,
                            callbacks: {
                                label: function (context) {
                                    return ' ' + context.raw + ' Products';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: LABEL_COLOR,
                                font: { size: 11 },
                                maxRotation: 35,
                                minRotation: 0
                            }
                        },
                        y: {
                            grid: { color: SLATE_GRID },
                            ticks: {
                                color: LABEL_COLOR,
                                font: { size: 11 },
                                stepSize: 2,
                                precision: 0
                            }
                        }
                    }
                }
            };
        }

        // 3. Order Status Breakdown (Doughnut)
        function getStatusConfig() {
            var stData = rawData.status || { labels: ['No Orders'], values: [1] };
            return {
                type: 'doughnut',
                data: {
                    labels: stData.labels,
                    datasets: [{
                        data: stData.values,
                        backgroundColor: [
                            '#3b82f6', '#f59e0b', '#10b981', '#06b6d4',
                            '#8b5cf6', '#ef4444'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                padding: 12,
                                color: '#334155',
                                font: { size: 11.5, weight: '600' }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 6,
                            callbacks: {
                                label: function (context) {
                                    var label = context.label || '';
                                    var val = context.raw || 0;
                                    return ' ' + label + ': ' + val + ' orders';
                                }
                            }
                        }
                    }
                }
            };
        }

        // Initialize with default view: Revenue
        activeChart = new Chart(ctx, getRevenueConfig());

        // Handle Chart Metric Switcher
        var chartTabs = document.querySelectorAll('[data-chart-metric]');
        chartTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var metric = tab.getAttribute('data-chart-metric');

                chartTabs.forEach(function (t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                tab.classList.add('is-active');
                tab.setAttribute('aria-selected', 'true');

                if (activeChart) {
                    activeChart.destroy();
                }

                if (metric === 'categories') {
                    activeChart = new Chart(ctx, getCategoryConfig());
                } else if (metric === 'status') {
                    activeChart = new Chart(ctx, getStatusConfig());
                } else {
                    activeChart = new Chart(ctx, getRevenueConfig());
                }
            });
        });
    });
})();
