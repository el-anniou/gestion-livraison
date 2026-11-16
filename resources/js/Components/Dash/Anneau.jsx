import { useState } from 'react';

const RAYON = 15.9155; // circonférence de 100 : un segment se mesure directement en pourcentage

/** Répartition en anneau : survolez un segment ou sa ligne de légende pour le mettre en valeur. */
export default function Anneau({ segments, libelleCentre = 'colis' }) {
    const [actif, setActif] = useState(null);

    const visibles = segments.filter((segment) => segment.nombre > 0);
    const total = visibles.reduce((somme, segment) => somme + segment.nombre, 0);

    if (total === 0) {
        return <p className="py-10 text-center text-sm text-slate-400">Aucun colis sur la période.</p>;
    }

    let cumul = 0;
    const choisi = actif !== null ? visibles[actif] : null;

    return (
        <div className="flex min-w-0 flex-col items-center gap-4 sm:flex-row sm:items-center xl:flex-col 2xl:flex-row">
            <div className="relative h-36 w-36 shrink-0">
                <svg viewBox="0 0 42 42" className="h-full w-full -rotate-90">
                    <circle cx="21" cy="21" r={RAYON} fill="none" stroke="#f1f5f9" strokeWidth="5" />
                    {visibles.map((segment, i) => {
                        const part = (segment.nombre / total) * 100;
                        const decalage = -cumul;
                        cumul += part;

                        return (
                            <circle
                                key={segment.statut}
                                cx="21"
                                cy="21"
                                r={RAYON}
                                fill="none"
                                stroke={segment.couleur}
                                strokeWidth={actif === i ? 6.5 : 5}
                                strokeDasharray={`${part} ${100 - part}`}
                                strokeDashoffset={decalage}
                                className="cursor-pointer transition-all"
                                opacity={actif === null || actif === i ? 1 : 0.35}
                                onMouseEnter={() => setActif(i)}
                                onMouseLeave={() => setActif(null)}
                            />
                        );
                    })}
                </svg>

                <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span className="text-2xl font-semibold text-slate-900">{choisi ? choisi.nombre : total}</span>
                    <span className="max-w-[5rem] truncate text-[11px] text-slate-500">{choisi ? choisi.libelle : libelleCentre}</span>
                </div>
            </div>

            <ul className="w-full min-w-0 space-y-1 text-sm">
                {visibles.map((segment, i) => (
                    <li
                        key={segment.statut}
                        onMouseEnter={() => setActif(i)}
                        onMouseLeave={() => setActif(null)}
                        className={'flex cursor-default items-center justify-between gap-3 rounded-lg px-2 py-1 transition ' + (actif === i ? 'bg-slate-100' : '')}
                    >
                        <span className="flex min-w-0 items-center gap-2">
                            <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: segment.couleur }} />
                            <span className="truncate text-slate-700">{segment.libelle}</span>
                        </span>
                        <span className="shrink-0 font-medium text-slate-900">
                            {segment.nombre} <span className="text-xs font-normal text-slate-400">· {Math.round((segment.nombre / total) * 100)} %</span>
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}