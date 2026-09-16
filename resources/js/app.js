import './bootstrap';

// Count up the stat numbers on the library dashboard for a bit of life on load.
document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Let the little owner-count eyes follow the pointer, and glance around on their own when idle.
    const ownerEyes = document.querySelectorAll('.owner-count svg');
    if (ownerEyes.length && !prefersReducedMotion) {
        const RANGE = 3; // px of pupil travel — raise/lower to make the wander bigger/smaller
        let idleTimer = null;
        let idleAngle = 0;

        const setGaze = (angle) => {
            ownerEyes.forEach((eye) => {
                eye.style.setProperty('--eye-x', `${Math.cos(angle) * RANGE}px`);
                eye.style.setProperty('--eye-y', `${Math.sin(angle) * RANGE}px`);
            });
        };

        const startIdleGlance = () => {
            clearInterval(idleTimer);
            idleTimer = setInterval(() => {
                idleAngle += (Math.random() * 2 - 1) * 1.4;
                setGaze(idleAngle);
            }, 1400);
        };

        document.addEventListener('pointermove', (event) => {
            ownerEyes.forEach((eye) => {
                const box = eye.getBoundingClientRect();
                const angle = Math.atan2(event.clientY - (box.top + box.height / 2), event.clientX - (box.left + box.width / 2));
                eye.style.setProperty('--eye-x', `${Math.cos(angle) * RANGE}px`);
                eye.style.setProperty('--eye-y', `${Math.sin(angle) * RANGE}px`);
            });
            startIdleGlance();
        }, { passive: true });

        startIdleGlance();
    }

    document.querySelectorAll('.stats strong').forEach((el) => {
        const target = parseInt(el.textContent, 10);
        if (Number.isNaN(target) || prefersReducedMotion) return;
        const duration = 700;
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(eased * target);
            if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });

    // Stagger the book card entrance animation slightly so grids feel less mechanical.
    if (!prefersReducedMotion) {
        document.querySelectorAll('.book-grid .book-card, .trending-grid .book-card').forEach((card, i) => {
            card.style.animationDelay = `${Math.min(i, 8) * 45}ms`;
        });
    }

    // Paused books remain in progress, so readers can retain and update the
    // page where they stopped before resuming.
    document.querySelectorAll('form:has([data-reading-fields])').forEach((form) => {
        const status = form.querySelector('select[name="status"]');
        const readingFields = form.querySelectorAll('[data-reading-fields]');
        if (!status) return;

        const syncReadingFields = () => {
            readingFields.forEach((field) => {
                field.hidden = !['reading', 'paused'].includes(status.value);
            });
        };

        status.addEventListener('change', syncReadingFields);
        syncReadingFields();
    });
});
