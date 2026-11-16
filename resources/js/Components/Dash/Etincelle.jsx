/** Petite courbe sans axes, pour montrer la tendance d'un indicateur. */
export default function Etincelle({ valeurs, couleur = 'currentColor', className = 'h-8 w-full' }) {
    if (!valeurs || valeurs.length < 2) {
        return null;
    }

    const max = Math.max(...valeurs, 1);
    const pas = 100 / (valeurs.length - 1);
    const points = valeurs.map((v, i) => `${(i * pas).toFixed(2)} ${(29 - (Number(v) / max) * 27).toFixed(2)}`);
    const ligne = 'M' + points.join(' L');

    return (
        <svg viewBox="0 0 100 30" preserveAspectRatio="none" className={className} aria-hidden="true">
            <path d={`${ligne} L100 30 L0 30 Z`} fill={couleur} opacity="0.12" />
            <path
                d={ligne}
                fill="none"
                stroke={couleur}
                strokeWidth="1.8"
                strokeLinejoin="round"
                strokeLinecap="round"
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}