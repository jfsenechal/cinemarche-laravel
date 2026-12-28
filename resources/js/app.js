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
