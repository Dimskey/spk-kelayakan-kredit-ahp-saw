import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Scroll-reveal observer for `.reveal-up` elements and `.count-up` metrics.
 */
document.addEventListener('DOMContentLoaded', () => {
    const revealEls = document.querySelectorAll('.reveal-up');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reducedMotion || !('IntersectionObserver' in window)) {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    } else {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
        );

        revealEls.forEach((el) => observer.observe(el));
    }

    // Number count-up animation for elements with data-count-to
    const counterEls = document.querySelectorAll('[data-count-to]');
    const animateCounter = (el) => {
        const target = parseFloat(el.dataset.countTo || '0');
        const decimals = parseInt(el.dataset.decimals || '0', 10);
        const prefix = el.dataset.prefix || '';
        const suffix = el.dataset.suffix || '';

        if (reducedMotion) {
            el.textContent = `${prefix}${target.toFixed(decimals)}${suffix}`;
            return;
        }

        const duration = 1100;
        const start = performance.now();

        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const value = target * eased;
            el.textContent = `${prefix}${value.toFixed(decimals)}${suffix}`;
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };

        requestAnimationFrame(step);
    };

    if (!('IntersectionObserver' in window) || reducedMotion) {
        counterEls.forEach(animateCounter);
    } else {
        const counterObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        counterObserver.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.3 }
        );

        counterEls.forEach((el) => counterObserver.observe(el));
    }
});

/**
 * Interactive Hero Stage with mouse parallax + auto-cycling slides.
 */
window.landingHero = function () {
    return {
        activeSlide: 0,
        paused: false,
        mouseX: 0,
        mouseY: 0,
        timer: null,
        slides: [
            {
                badge: 'AHP CR 0.0074',
                caption: 'Evaluasi kredit B2B terstruktur & konsisten dengan',
            },
            {
                badge: '5 KRITERIA AHP',
                caption: 'Validasi bobot matriks berpasangan real-time pada',
            },
            {
                badge: 'SAW V = 0.9430',
                caption: 'Perankingan objektif & audit legalitas otomatis di',
            },
        ],
        init() {
            this.timer = setInterval(() => {
                if (!this.paused) {
                    this.activeSlide = (this.activeSlide + 1) % this.slides.length;
                }
            }, 4500);
        },
        handleMouseMove(e) {
            const rect = e.currentTarget.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            const ny = (e.clientY - rect.top) / rect.height - 0.5;
            this.mouseX = nx * 16;
            this.mouseY = ny * 16;
        },
        resetParallax() {
            this.mouseX = 0;
            this.mouseY = 0;
        },
    };
};

/**
 * Interactive AHP -> SAW -> Audit Credit Simulator.
 */
window.creditSimulator = function () {
    return {
        // Bobot AHP contoh (total = 1.00)
        weights: {
            c1: 0.34, // Histori Pembayaran (Benefit)
            c2: 0.24, // Rasio Utang / Likuiditas (Benefit/Skor)
            c3: 0.18, // Omzet & Kapasitas Order (Benefit)
            c4: 0.14, // Lama Kemitraan B2B (Benefit)
            c5: 0.10, // Kelengkapan Legalitas NIB/NPWP/SPPKP (Benefit)
        },
        scores: {
            c1: 88,
            c2: 80,
            c3: 85,
            c4: 75,
            c5: 100,
        },
        applyPreset(type) {
            if (type === 'ideal') {
                this.scores = { c1: 94, c2: 86, c3: 90, c4: 85, c5: 100 };
            } else if (type === 'medium') {
                this.scores = { c1: 70, c2: 64, c3: 72, c4: 60, c5: 75 };
            } else {
                this.scores = { c1: 42, c2: 38, c3: 50, c4: 30, c5: 40 };
            }
        },
        get preferenceScore() {
            const v =
                (this.scores.c1 / 100) * this.weights.c1 +
                (this.scores.c2 / 100) * this.weights.c2 +
                (this.scores.c3 / 100) * this.weights.c3 +
                (this.scores.c4 / 100) * this.weights.c4 +
                (this.scores.c5 / 100) * this.weights.c5;
            return Math.min(Math.max(v, 0), 1);
        },
        get percentage() {
            return Math.round(this.preferenceScore * 100);
        },
        get ringOffset() {
            const circumference = 2 * Math.PI * 44; // r = 44 -> ~276.46
            return circumference * (1 - this.preferenceScore);
        },
        get decision() {
            const v = this.preferenceScore;
            if (this.scores.c5 < 50 || v < 0.58) {
                return {
                    code: 'CBD',
                    label: 'Cash Before Delivery',
                    statusClass: 'status-cbd',
                    ringColor: '#be123c',
                    note:
                        this.scores.c5 < 50
                            ? 'Audit Gate: Dokumen legalitas (NIB/NPWP/SPPKP) belum memadai.'
                            : 'Skor preferensi di bawah ambang kredit bertempo. Disarankan pembayaran tunai di muka.',
                };
            }
            if (v >= 0.78) {
                return {
                    code: 'NET_30',
                    label: 'Kredit Tempo 30 Hari',
                    statusClass: 'status-net30',
                    ringColor: '#047857',
                    note: 'Memenuhi ambang batas SAW ≥ 0.78 dan lulus audit legalitas tanpa flag risiko.',
                };
            }
            return {
                code: 'NET_14',
                label: 'Kredit Tempo 14 Hari',
                statusClass: 'status-net14',
                ringColor: '#b45309',
                note: 'Kelayakan moderat (0.58 – 0.77). Disarankan limit awal bertempo pendek 14 hari.',
            };
        },
    };
};

Alpine.start();
