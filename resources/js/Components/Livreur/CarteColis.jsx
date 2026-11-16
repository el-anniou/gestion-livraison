import StatutBadge from '@/Components/StatutBadge';
import { Carte } from '@/Components/Ui';

/** Un colis de la tournée : où aller, qui appeler, et (si la tournée est en cours) les deux boutons Échec / Livré. */
export default function CarteColis({ colis, onLivrer, onEchec }) {
    const carte = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(colis.adresse + ', Antananarivo, Madagascar');
    const telephone = colis.telephone ? 'tel:' + colis.telephone.replace(/[^\d+]/g, '') : null;

    return (
        <Carte className="overflow-hidden">
            <div className="p-4">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex min-w-0 items-start gap-3">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-800">
                            {colis.ordre}
                        </span>
                        <div className="min-w-0">
                            <p className="font-semibold text-slate-900">{colis.client}</p>
                            <p className="text-sm text-slate-600">{colis.adresse}</p>
                            <p className="text-xs text-slate-500">{colis.zone}</p>
                        </div>
                    </div>
                    <StatutBadge valeur={colis.statut} libelle={colis.statut_libelle} />
                </div>

                <div className="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    <span className="font-medium">{colis.reference}</span>
                    <span>· {colis.description}</span>
                    <span>· {Number(colis.poids)} kg</span>
                    {colis.fragile && (
                        <span className="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Fragile</span>
                    )}
                </div>

                <div className="mt-3 flex gap-2">
                    <a
                        href={carte}
                        target="_blank"
                        rel="noreferrer"
                        className="flex h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        <svg className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
                            <circle cx="12" cy="10.5" r="2.3" />
                        </svg>
                        Itinéraire
                    </a>
                    {telephone && (
                        <a
                            href={telephone}
                            className="flex h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            <svg className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"
                                />
                            </svg>
                            Appeler
                        </a>
                    )}
                </div>

                {colis.resultat && (
                    <p
                        className={
                            'mt-3 rounded-xl px-3 py-2 text-sm ' +
                            (colis.resultat.issue === 'SUCCES' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800')
                        }
                    >
                        {colis.resultat.libelle}
                        <span className="block text-xs opacity-80">{colis.resultat.date}</span>
                    </p>
                )}
            </div>

            {colis.a_traiter && (
                <div className="grid grid-cols-2 gap-px border-t border-slate-200 bg-slate-200">
                    <button type="button" onClick={onEchec} className="h-14 bg-white text-base font-semibold text-red-700 hover:bg-red-50">
                        Échec
                    </button>
                    <button type="button" onClick={onLivrer} className="h-14 bg-green-700 text-base font-semibold text-white hover:bg-green-600">
                        Livré
                    </button>
                </div>
            )}
        </Carte>
    );
}