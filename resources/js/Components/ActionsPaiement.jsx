import AnnulationPaiement from '@/Components/AnnulationPaiement';
import { router } from '@inertiajs/react';

/** Actions possibles sur un paiement : le valider (s'il est en attente) ou l'annuler avec un motif. */
export default function ActionsPaiement({ paiement }) {
    const valider = () => router.post(route('paiements.valider', paiement.id), {}, { preserveScroll: true });

    if (!paiement.peut_valider && !paiement.peut_annuler) {
        return null;
    }

    return (
        <div className="space-y-2">
            {paiement.peut_valider && (
                <button
                    type="button"
                    onClick={valider}
                    className="rounded-md bg-green-700 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-white hover:bg-green-600"
                >
                    Valider le paiement
                </button>
            )}
            {paiement.peut_annuler && <AnnulationPaiement paiement={paiement} />}
        </div>
    );
}