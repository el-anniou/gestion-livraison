import { jourComplet, jourCourt } from '@/Components/Dash/outils';
import { useId, useRef, useState } from 'react';

const L = 600;
const H = 200;
const HAUT = 14;
const BAS = 4;

/** Courbes sur une période, survolables (ou touchables) : une infobulle donne les valeurs du jour. */
export default function GraphiqueCourbe({ points, series, format = (v) => String(v), hauteur = 'h-56' }) {
    const [survol, setSurvol] = useState(null);
    const zone = useRef(null);
    const identifiant = useId().replace(/:/g, '');

    const n = points.length;

    if (n === 0) {
        return <div className={'flex items-center justify-center text-sm text-slate-400 ' + hauteur}>Aucune donnée.</div>;
    }

    const max = Math.max(1, ...points.flatMap((p) => series.map((s) => Number(p[s.cle] ?? 0))));
    const x = (i) => (n < 2 ? L / 2 : (i / (n - 1)) * L);
    const y = (v) => H - BAS - (Number(v) / max) * (H - HAUT - BAS);
    const trace = (cle) => points.map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)} ${y(p[cle] ?? 0).toFixed(1)}`).join(' ');
    const aire = `${trace(series[0].cle)} L${x(n - 1).toFixed(1)} ${H} L${x(0).toFixed(1)} ${H} Z`;

    const suivre = (clientX) => {
        const cadre = zone.current.getBoundingClientRect();
        const rapport = Math.min(1, Math.max(0, (clientX - cadre.left) / cadre.width));

        setSurvol(Math.round(rapport * (n - 1)));
    };

    const point = survol !== null ? points[survol] : null;
    const pourcent = survol !== null ? (n < 2 ? 50 : (survol / (n - 1)) * 100) : 0;

    return (
        <div className="min-w-0">
            <div
                ref={zone}
                className={'relative w-full touch-pan-y ' + hauteur}
                onMouseMove={(e) => suivre(e.clientX)}
                onMouseLeave={() => setSurvol(null)}
                onTouchMove={(e) => suivre(e.touches[0].clientX)}
                onTouchEnd={() => setSurvol(null)}
            >
                <svg viewBox={`0 0 ${L} ${H}`} preserveAspectRatio="none" className="absolute inset-0 h-full w-full">
                    <defs>
                        <linearGradient id={`degrade-${identifiant}`} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor={series[0].couleur} stopOpacity="0.28" />
                            <stop offset="100%" stopColor={series[0].couleur} stopOpacity="0" />
                        </linearGradient>
                    </defs>

                    {[0.25, 0.5, 0.75].map((f) => (
                        <line key={f} x1="0" x2={L} y1={H * f} y2={H * f} stroke="#e2e8f0" strokeDasharray="4 6" vectorEffect="non-scaling-stroke" />
                    ))}

                    <path d={aire} fill={`url(#degrade-${identifiant})`} />

                    {series.map((s) => (
                        <path
                            key={s.cle}
                            d={trace(s.cle)}
                            fill="none"
                            stroke={s.couleur}
                            strokeWidth="2.2"
                            strokeLinejoin="round"
                            strokeLinecap="round"
                            vectorEffect="non-scaling-stroke"
                        />
                    ))}
                </svg>

                <span className="pointer-events-none absolute left-0 top-0 text-[10px] text-slate-400">{format(max)}</span>

                {point && (
                    <>
                        <span className="pointer-events-none absolute bottom-0 top-0 w-px bg-slate-300" style={{ left: pourcent + '%' }} />

                        {series.map((s) => (
                            <span
                                key={s.cle}
                                className="pointer-events-none absolute h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white"
                                style={{ left: pourcent + '%', top: (y(point[s.cle] ?? 0) / H) * 100 + '%', backgroundColor: s.couleur }}
                            />
                        ))}

                        <div
                            className={
                                'pointer-events-none absolute top-0 z-10 min-w-[8rem] rounded-lg bg-slate-900 px-3 py-2 text-xs text-white shadow-lg ' +
                                (pourcent > 65 ? '-translate-x-full -ml-3' : 'ml-3')
                            }
                            style={{ left: pourcent + '%' }}
                        >
                            <p className="mb-1 font-semibold capitalize">{jourComplet(point.jour)}</p>
                            {series.map((s) => (
                                <p key={s.cle} className="flex items-center justify-between gap-4">
                                    <span className="flex items-center gap-1.5">
                                        <span className="h-2 w-2 rounded-full" style={{ backgroundColor: s.couleur }} />
                                        {s.libelle}
                                    </span>
                                    <span className="font-semibold">{format(point[s.cle] ?? 0)}</span>
                                </p>
                            ))}
                        </div>
                    </>
                )}
            </div>

            <div className="mt-2 flex justify-between text-[11px] text-slate-400">
                <span>{jourCourt(points[0].jour)}</span>
                {n > 2 && <span>{jourCourt(points[Math.floor((n - 1) / 2)].jour)}</span>}
                <span>{jourCourt(points[n - 1].jour)}</span>
            </div>
        </div>
    );
}