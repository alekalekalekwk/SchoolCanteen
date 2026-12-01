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

/**
 * Penanda bahwa halaman sudah selesai dimuat. Elemen yang muncul setelah ini
 * (misalnya pesanan baru dari wire:poll) dianggap "baru datang" dan dianimasikan;
 * elemen yang sudah ada sejak halaman dibuka tidak.
 */
let pageSettled = false;
const settlePage = () => {
    pageSettled = false;
    setTimeout(() => {
        pageSettled = true;
    }, 600);
};
document.addEventListener('livewire:navigated', settlePage);
document.addEventListener('DOMContentLoaded', settlePage);

/**
 * Nampan di halaman depan bergerak seperti bar equalizer: tingginya naik-turun
 * dari dasar, tiap nampan dengan tempo sendiri, dan melompat kecil saat disentuh
 * kursor.
 */
const startBobbing = (cards) => {
    cards.forEach((card, i) => {
        const base = card.offsetHeight;
        const peaks = [1.9, 0.55, 1.5, 0.7, 2.1, 0.6];
        const lows = [0.6, 1.6, 0.5, 1.8, 0.65, 1.5];

        animate(card, {
            height: [
                { to: base * peaks[i % peaks.length], duration: 520 + i * 60 },
                { to: base * lows[i % lows.length], duration: 460 + i * 50 },
                { to: base, duration: 500 },
            ],
            delay: i * 90,
            ease: 'inOutSine',
            loop: true,
        });

        card.addEventListener('mouseenter', () => {
            animate(card, {
                scale: [1, 1.12, 1],
                duration: 500,
                ease: 'outElastic(1, .45)',
            });
        });
    });
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * x-arrive: pesanan yang baru masuk saat halaman sedang terbuka meluncur
     * dari atas dan sempat bersinar oranye, supaya penjual sadar ada order baru.
     */
    Alpine.directive('arrive', (el) => {
        if (!pageSettled || prefersReducedMotion()) {
            return;
        }

        animate(el, {
            opacity: [0, 1],
            translateY: [-24, 0],
            scale: [0.97, 1],
            duration: 600,
            ease: 'outBack(1.4)',
        });
        animate(el, {
            boxShadow: ['0 0 0 6px rgba(242, 160, 61, 0.55)', '0 0 0 0px rgba(242, 160, 61, 0)'],
            duration: 1600,
            delay: 300,
            ease: 'outQuad',
        });
    });

    /**
     * x-pop: pesan berhasil/gagal muncul dengan sedikit pantulan, lalu ikon
     * centangnya tergambar.
     */
    Alpine.directive('pop', (el) => {
        if (prefersReducedMotion()) {
            return;
        }

        animate(el, {
            opacity: [0, 1],
            translateY: [-8, 0],
            scale: [0.98, 1],
            duration: 450,
            ease: 'outBack(2)',
        });

        const path = el.querySelector('svg path');
        if (path?.getTotalLength) {
            const length = path.getTotalLength();
            path.style.strokeDasharray = length;
            animate(path, { strokeDashoffset: [length, 0], duration: 500, delay: 200, ease: 'outQuad' });
        }
    });

    /**
     * x-progress: jalur status pesanan Diproses, Siap diambil, Selesai.
     * Isian jalur bergerak ke langkah sekarang; kalau status naik saat halaman
     * terbuka (dari wire:poll), titik langkah barunya berdenyut.
     */
    Alpine.directive('progress', (el, _, { cleanup }) => {
        const fill = el.querySelector('[data-progress-fill]');
        const steps = el.querySelectorAll('[data-progress-step]');
        const lastStep = Math.max(steps.length - 1, 1);
        const widthFor = (step) => `${(step / lastStep) * 100}%`;
        const initial = Number(el.dataset.value ?? 0);

        if (prefersReducedMotion()) {
            fill.style.width = widthFor(initial);
        } else {
            fill.style.width = '0%';
            animate(fill, { width: widthFor(initial), duration: 900, delay: 150, ease: 'outExpo' });
        }

        const stop = watchValue(el, (from, to) => {
            if (prefersReducedMotion()) {
                fill.style.width = widthFor(to);

                return;
            }

            animate(fill, { width: [widthFor(from), widthFor(to)], duration: 800, ease: 'outExpo' });

            const dot = steps[to];
            if (dot && to > from) {
                animate(dot, { scale: [1, 1.8, 1], duration: 700, delay: 350, ease: 'outElastic(1, .5)' });
            }
        });

        cleanup(stop);
    });

    /**
     * x-saved: baris menu sempat menyala hijau saat stoknya berubah, sebagai
     * tanda bahwa angka itu yang baru saja disimpan.
     */
    Alpine.directive('saved', (el, _, { cleanup }) => {
        const stop = watchValue(el, () => {
            if (prefersReducedMotion()) {
                return;
            }

            animate(el, {
                backgroundColor: ['rgba(46, 125, 79, 0.16)', 'rgba(46, 125, 79, 0)'],
                duration: 1400,
                ease: 'outQuad',
            });
        });

        cleanup(stop);
    });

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
            onComplete: () => {
                if (el.hasAttribute('data-bob')) {
                    startBobbing(cards);
                }
            },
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
