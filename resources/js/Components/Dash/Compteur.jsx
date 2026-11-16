import { useEffect, useRef, useState } from 'react';

const FORMAT = (n) => Math.round(n).toLocaleString('fr-FR');

/** Un nombre qui glisse vers sa nouvelle valeur quand les chiffres changent. */
export default function Compteur({ valeur, format = FORMAT, duree = 700 }) {
    const [affiche, setAffiche] = useState(Number(valeur ?? 0));
    const depart = useRef(Number(valeur ?? 0));

    useEffect(() => {
        if (valeur === null || valeur === undefined) {
            return;
        }

        const de = depart.current;
        const vers = Number(valeur);

        if (de === vers) {
            setAffiche(vers);

            return;
        }

        const debut = performance.now();
        let image;

        const pas = (t) => {
            const avancement = Math.min(1, (t - debut) / duree);
            const adouci = 1 - Math.pow(1 - avancement, 3);
            const courant = de + (vers - de) * adouci;

            setAffiche(courant);
            depart.current = courant;

            if (avancement < 1) {
                image = requestAnimationFrame(pas);
            } else {
                depart.current = vers;
            }
        };

        image = requestAnimationFrame(pas);

        return () => cancelAnimationFrame(image);
    }, [valeur]);

    if (valeur === null || valeur === undefined) {
        return <>—</>;
    }

    return <>{format(affiche)}</>;
}