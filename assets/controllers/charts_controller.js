import { Controller } from '@hotwired/stimulus';
import {
    Chart,
    ArcElement,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    DoughnutController,
    BarController,
    LineController,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    DoughnutController,
    BarController,
    LineController,
    Tooltip,
    Legend,
    Filler
);

export default class extends Controller {
    static values = {
        type: String,
        payload: Object,
    };

    connect() {
        this.render();
        this.onThemeChange = () => {
            if (this.chart) this.chart.destroy();
            this.render();
        };
        window.addEventListener('hd:theme-changed', this.onThemeChange);
    }

    disconnect() {
        window.removeEventListener('hd:theme-changed', this.onThemeChange);
        if (this.chart) this.chart.destroy();
    }

    render() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const textColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.06)';
        const p = this.payloadValue || {};

        if (this.typeValue === 'status') {
            this.chart = new Chart(this.element, {
                type: 'doughnut',
                data: {
                    labels: p.labels || [],
                    datasets: [{
                        data: p.values || [],
                        backgroundColor: ['#3b82f6', '#f59e0b', '#6366f1', '#f97316', '#22c55e'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: textColor, boxWidth: 10, padding: 14 } },
                    },
                },
            });
            return;
        }

        if (this.typeValue === 'trend') {
            this.chart = new Chart(this.element, {
                type: 'line',
                data: {
                    labels: p.labels || [],
                    datasets: [
                        {
                            label: 'Criados',
                            data: p.created || [],
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.12)',
                            tension: 0.35,
                            fill: true,
                            pointRadius: 2,
                        },
                        {
                            label: 'Finalizados',
                            data: p.resolved || [],
                            borderColor: '#16a34a',
                            backgroundColor: 'rgba(22, 163, 74, 0.1)',
                            tension: 0.35,
                            fill: true,
                            pointRadius: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { color: textColor } } },
                    scales: {
                        x: { ticks: { color: textColor, maxTicksLimit: 8 }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: textColor, precision: 0 }, grid: { color: gridColor } },
                    },
                },
            });
            return;
        }

        if (this.typeValue === 'category') {
            this.chart = new Chart(this.element, {
                type: 'bar',
                data: {
                    labels: p.labels || [],
                    datasets: [{
                        label: 'Chamados',
                        data: p.values || [],
                        backgroundColor: '#6366f1',
                        borderRadius: 6,
                        maxBarThickness: 40,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: textColor }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: textColor, precision: 0 }, grid: { color: gridColor } },
                    },
                },
            });
        }
    }
}
