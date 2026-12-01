import Chart from 'chart.js/auto';

/**
 * Grafik batang pendapatan per booth di halaman Rekap Penjualan.
 * Komponen Alpine ini dibuat ulang setiap kali data filter berubah.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('salesChart', (labels, values) => ({
        chart: null,

        init() {
            const styles = getComputedStyle(document.documentElement);
            const accent = styles.getPropertyValue('--color-accent').trim() || '#C2531A';
            const muted = styles.getPropertyValue('--color-ink-muted').trim() || '#5F5E5A';
            const line = styles.getPropertyValue('--color-line').trim() || '#E6E5E1';
            const rupiah = (value) => 'Rp ' + Number(value).toLocaleString('id-ID');

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{ label: 'Pendapatan', data: values, backgroundColor: accent, borderRadius: 4, maxBarThickness: 48 }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (context) => rupiah(context.parsed.y) } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: muted } },
                        y: { beginAtZero: true, grid: { color: line }, ticks: { color: muted, callback: rupiah } },
                    },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));
});
