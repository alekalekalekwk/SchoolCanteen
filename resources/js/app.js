import Chart from 'chart.js/auto';
import { animate, stagger } from 'animejs';

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const formatNumber = (value) => Math.round(value).toLocaleString('id-ID');

/**
 * Pantau atribut data-value pada elemen. Livewire mengganti atribut ini setiap
 * render ulang, jadi kita bisa menganimasikan perubahan dari nilai lama ke baru.
 */
const watchValue = (el, onChange) => {
    let previous = Number(el.dataset.value ?? 0);

    const observer = new MutationObserver(() => {
        const next = Number(el.dataset.value ?? 0);
        if (next !== previous) {
            onChange(previous, next);
            previous = next;
        }
    });

    observer.observe(el, { attributes: true, attributeFilter: ['data-value'] });

    return () => observer.disconnect();
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * x-deal: kartu booth "dibagikan" satu per satu seperti nampan di meja kantin.
     * Satu-satunya animasi yang berjalan tanpa aksi pengguna.
     */
    Alpine.directive('deal', (el) => {
        if (prefersReducedMotion()) {
            return;
        }

        const cards = el.querySelectorAll('[data-deal]');
        cards.forEach((card) => {
            card.style.opacity = '0';
        });

        animate(cards, {
            opacity: [0, 1],
            translateY: [18, 0],
            rotate: (_, i) => [i % 2 === 0 ? -3 : 3, 0],
            scale: [0.96, 1],
            delay: stagger(70),
            duration: 650,
            ease: 'outBack(1.6)',
        });
    });

    /**
     * x-count: angka bergulir dari nilai lama ke nilai baru, misalnya total harga
     * yang berubah saat jumlah menu ditambah.
     */
    Alpine.directive('count', (el, _, { cleanup }) => {
        const prefix = el.dataset.prefix ?? '';
        const stop = watchValue(el, (from, to) => {
            if (prefersReducedMotion()) {
                return;
            }

            const counter = { value: from };
            el.textContent = prefix + formatNumber(from);

            animate(counter, {
                value: to,
                duration: 550,
                ease: 'outExpo',
                onUpdate: () => {
                    el.textContent = prefix + formatNumber(counter.value);
                },
            });
        });

        cleanup(stop);
    });

    /**
     * x-bump: angka jumlah membesar sebentar saat berubah, menandai apa yang baru
     * saja ditambah atau dikurangi.
     */
    Alpine.directive('bump', (el, _, { cleanup }) => {
        const stop = watchValue(el, (from, to) => {
            if (prefersReducedMotion()) {
                return;
            }

            animate(el, {
                scale: [1, to > from ? 1.45 : 0.7, 1],
                translateY: [0, to > from ? -3 : 3, 0],
                duration: 380,
                ease: 'outQuad',
            });
        });

        cleanup(stop);
    });

    /**
     * Grafik batang pendapatan per booth di halaman Rekap Penjualan.
     * Komponen ini dibuat ulang setiap kali data filter berubah.
     */
    Alpine.data('salesChart', (labels, values) => ({
        chart: null,

        init() {
            const styles = getComputedStyle(document.documentElement);
            const read = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
            const trays = ['--color-tray-tomato', '--color-tray-teal', '--color-tray-mustard', '--color-tray-leaf', '--color-tray-plum', '--color-tray-sky']
                .map((name) => read(name, '#8C2A35'));
            const muted = read('--color-ink-muted', '#4F5752');
            const line = read('--color-line', '#E1E6DC');
            const rupiah = (value) => 'Rp ' + Number(value).toLocaleString('id-ID');

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Pendapatan',
                        data: values,
                        backgroundColor: values.map((_, i) => trays[i % trays.length]),
                        borderRadius: 6,
                        maxBarThickness: 56,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion() ? false : { duration: 700, easing: 'easeOutQuart' },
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
