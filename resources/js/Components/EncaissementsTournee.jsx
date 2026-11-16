import FormulaireEncaissement from '@/Components/FormulaireEncaissement';
import StatutBadge from '@/Components/StatutBadge';
import { Carte } from '@/Components/Ui';
import { ar } from '@/format';
import { useState } from 'react';

/** Une commande de la tournée : déjà payée, en attente de validation, à encaisser, ou pas encore. */
function CarteEncaissement({ commande, modes }) {
    const [ouvert, setOuvert] = useState(false);

    return (
        <Carte className="p-4">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <p className="font-semibold text-slate-900">{commande.reference}</p>
                    <p className="text-sm text-slate-600">
                        {commande.client} · {ar(commande.montant)}
                    </p>
                </div>
                <StatutBadge valeur={commande.statut} libelle={commande.statut_libelle} />
            </div>

            {/* Le client a déjà payé (par exemple à l'agence) : le livreur livre, sans encaisser */}
            {commande.paiement && commande.paiement.statut === 'PAYE' && (
                <p className="mt-3 rounded-xl bg-green-50 px-3 py-2 text-sm text-green-800">
                    Déjà payée : rien à encaisser. {ar(commande.paiement.montant)} · {commande.paiement.mode} · {commande.paiement.date}
                </p>
            )}

            {commande.paiement && commande.paiement.statut === 'EN_ATTENTE' && (
                <p className="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    Paiement de {ar(commande.paiement.montant)} annoncé, en attente de validation par l'agence : rien à encaisser.
                </p>
            )}

            {!commande.paiement && !commande.a_encaisser && (
                <p className="mt-3 text-sm text-slate-500">À encaisser après la livraison d'au moins un colis de cette commande.</p>
            )}

            {commande.a_encaisser &&
                (ouvert ? (
                    <FormulaireEncaissement
                        commande={commande}
                        modes={modes}
                        action={route('livreur.commandes.paiement.store', commande.id)}
                    />
                ) : (
                    <button
                        type="button"
                        onClick={() => setOuvert(true)}
                        className="mt-3 h-12 w-full rounded-xl bg-green-700 text-base font-semibold text-white shadow hover:bg-green-600"
                    >
                        Encaisser {ar(commande.montant)}
                    </button>
                ))}
        </Carte>
    );
}

/** Section « Encaissements » de la tournée du livreur : une carte par commande. */
export default function EncaissementsTournee({ commandes, modes }) {
    if (commandes.length === 0) {
        return null;
    }

    return (
        <section className="mt-8">
            <h3 className="mb-3 text-lg font-semibold text-slate-900">Encaissements</h3>

            <div className="space-y-3">
                {commandes.map((commande) => (
                    <CarteEncaissement key={commande.id} commande={commande} modes={modes} />
                ))}
            </div>
        </section>
    );
}