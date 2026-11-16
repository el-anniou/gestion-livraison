const ETAPES = [
    { cle: 'EN_ATTENTE', libelle: 'Enregistrée' },
    { cle: 'CONFIRMEE', libelle: 'Confirmée' },
    { cle: 'EN_PREPARATION', libelle: 'En préparation' },
    { cle: 'EN_LIVRAISON', libelle: 'En livraison' },
    { cle: 'LIVREE', libelle: 'Livrée' },
];

/** Barre d'avancement d'une commande : les étapes franchies, l'étape en cours, les étapes à venir. */
export default function SuiviCommande({ statut }) {
    const courant = ETAPES.findIndex((etape) => etape.cle === statut);
    const terminee = statut === 'LIVREE';

    return (
        <ol className="grid grid-cols-5" aria-label="Avancement de la commande">
            {ETAPES.map((etape, i) => {
                const faite = i < courant || terminee;
                const actuelle = i === courant && !terminee;

                return (
                    <li key={etape.cle} className="relative flex flex-col items-center text-center">
                        {/* Trait vers l'étape précédente */}
                        {i > 0 && (
                            <span
                                className={'absolute right-1/2 top-4 h-0.5 w-full ' + (i <= courant || terminee ? 'bg-blue-700' : 'bg-slate-200')}
                                aria-hidden="true"
                            />
                        )}

                        <span
                            className={
                                'relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold ' +
                                (faite
                                    ? 'bg-blue-700 text-white'
                                    : actuelle
                                      ? 'bg-white text-blue-800 ring-4 ring-blue-200 border-2 border-blue-700'
                                      : 'bg-slate-100 text-slate-400')
                            }
                        >
                            {faite ? (
                                <svg className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="3" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            ) : (
                                i + 1
                            )}
                        </span>

                        <span
                            className={
                                'mt-2 px-0.5 text-[11px] leading-tight sm:text-sm ' +
                                (actuelle ? 'font-semibold text-blue-900' : faite ? 'font-medium text-slate-700' : 'text-slate-400')
                            }
                        >
                            {etape.libelle}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}