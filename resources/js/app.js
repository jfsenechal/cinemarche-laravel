import './bootstrap';

// Polices servies par Vite : nécessaire pour les précharger avec Vite::asset().
import.meta.glob(['../fonts/*.woff2']);

// Infobulles du menu : Échap les ferme (WCAG 1.4.13).
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[role="tooltip"]').forEach((tip) => {
        const group = tip.parentElement;
        if (group.matches(':hover, :focus-within')) group.setAttribute('data-tip-ferme', '');
    });
});
['mouseleave', 'focusout'].forEach((type) => {
    document.addEventListener(
        type,
        (event) => {
            const group = event.target.closest?.('[data-tip-ferme]');
            if (group && !group.matches(':hover, :focus-within')) group.removeAttribute('data-tip-ferme');
        },
        true,
    );
});

// Entrées des sections : une seule fois, quand la section arrive à l'écran.
const revealTargets = document.querySelectorAll('[data-reveal]');
const onLoadTargets = document.querySelectorAll('.intro-chute, .mise-au-point');
if ('IntersectionObserver' in window && (revealTargets.length || onLoadTargets.length)) {
    document.documentElement.classList.add('reveal-pret');
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('est-revele');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.15 },
    );
    revealTargets.forEach((target) => observer.observe(target));
    // Au chargement : une image attend d'être chargée, pour ne pas se mettre au point à vide.
    onLoadTargets.forEach((target) => {
        const reveal = () => requestAnimationFrame(() => requestAnimationFrame(() => target.classList.add('est-revele')));
        if (target instanceof HTMLImageElement && !target.complete) {
            target.addEventListener('load', reveal, { once: true });
            target.addEventListener('error', reveal, { once: true });
        } else {
            reveal();
        }
    });
}
