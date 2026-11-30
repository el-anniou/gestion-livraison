import { useEffect, useRef, useState } from 'react';

/** Passe à `true` la première fois que l'élément (la `ref` renvoyée) entre dans l'écran. */
export function useVu(seuil = 0.2) {
    const ref = useRef(null);
    const [vu, setVu] = useState(false);

    useEffect(() => {
        const noeud = ref.current;

        if (!noeud) {
            return;
        }

        if (typeof IntersectionObserver === 'undefined') {
            setVu(true);

            return;
        }

        const observateur = new IntersectionObserver(
            ([entree]) => {
                if (entree.isIntersecting) {
                    setVu(true);
                    observateur.disconnect();
                }
            },
            { threshold: seuil },
        );

        observateur.observe(noeud);

        return () => observateur.disconnect();
    }, [seuil]);

    return [ref, vu];
}

/** Compte de 0 jusqu'à `cible` quand `actif` devient vrai. Sans animation si le système demande de les réduire. */
export function useCompteur(cible, actif, duree = 1200) {
    const [valeur, setValeur] = useState(0);

    useEffect(() => {
        if (!actif || !Number.isFinite(cible)) {
            return;
        }

        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            setValeur(cible);

            return;
        }

        const debut = performance.now();
        let image;

        const pas = (t) => {
            const avancement = Math.min(1, (t - debut) / duree);

            setValeur(Math.round(cible * (1 - Math.pow(1 - avancement, 3))));

            if (avancement < 1) {
                image = requestAnimationFrame(pas);
            }
        };

        image = requestAnimationFrame(pas);

        return () => cancelAnimationFrame(image);
    }, [cible, actif, duree]);

    return valeur;
}