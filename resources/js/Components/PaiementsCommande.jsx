import ActionsPaiement from '@/Components/ActionsPaiement';
import FormulaireEncaissement from '@/Components/FormulaireEncaissement';
import StatutBadge from '@/Components/StatutBadge';
import { Carte, Tableau } from '@/Components/Ui';
import { ar } from '@/format';

/** Bloc « Paiement » de la fiche de commande : état, enregistrement (personnel), historique des paiements. */
export default function PaiementsCommande({ commande, paiements, modes, reglement, droits }) {
    const actif = paiements.find((p) => p.statut !== 'ANNULE');

    return (
        <section className="mt-8">
            <div className="mb-3 flex items-center gap-3">
                <h3 className="text-lg font-semibold text-slate-900">Paiement</h3>
                <StatutBadge valeur={reglement.valeur} libelle={reglement.libelle} />
            </div>

            <Carte className="p-5">
                {actif ? (
                    <p className={'text-sm ' + (actif.statut === 'PAYE' ? 'text-green-700' : 'text-amber-700')}>
                        {actif.statut === 'PAYE'
                            ? `Payée le ${actif.date} · ${ar(actif.montant)} · ${actif.mode} · enregistré par ${actif.saisi_par}`
                            : `Paiement de ${ar(actif.montant)} (${actif.mode}) annoncé le ${actif.date}, en attente de validation par l'agence.`}
                    </p>
                ) : droits.encaisser ? (
                    <p className="text-sm text-red-700">
                        Non payée : {ar(commande.montant)} à encaisser (à l'agence, ou par le livreur à la livraison).
                    </p>
                ) : commande.statut === 'EN_ATTENTE' || commande.statut === 'CONFIRMEE' ? (
                    <p className="text-sm text-slate-500">Le paiement s'enregistre une fois les colis pris en charge par l'agence.</p>
                ) : (
                    <p className="text-sm text-slate-500">Aucun paiement enregistré.</p>
                )}

                {droits.encaisser && (
                    <FormulaireEncaissement
                        commande={commande}
                        modes={modes}
                        action={route('commandes.paiements.store', commande.id)}
                        personnel
                    />
                )}
            </Carte>

            {paiements.length > 0 && (
                <div className="mt-4">
                    <Tableau
                        entetes={[
                            { libelle: 'Référence' },
                            { libelle: 'Montant', droite: true },
                            { libelle: 'Mode' },
                            { libelle: 'Date' },
                            { libelle: 'Statut' },
                            { libelle: '' },
                        ]}
                    >
                        {paiements.map((p) => (
                            <tr key={p.id}>
                                <td className="px-5 py-3 font-medium text-slate-900">{p.reference}</td>
                                <td className="px-5 py-3 text-right text-slate-900">{ar(p.montant)}</td>
                                <td className="px-5 py-3 text-slate-600">{p.mode}</td>
                                <td className="px-5 py-3 text-slate-600">
                                    {p.date}
                                    <div className="text-xs text-slate-400">par {p.saisi_par}</div>
                                </td>
                                <td className="px-5 py-3">
                                    <StatutBadge valeur={p.statut} libelle={p.statut_libelle} />
                                    {p.annulation && (
                                        <div className="mt-1 text-xs text-slate-500">
                                            Annulé par {p.annulation.par} le {p.annulation.le} : {p.annulation.motif}
                                        </div>
                                    )}
                                </td>
                                <td className="px-5 py-3">
                                    <ActionsPaiement paiement={p} />
                                </td>
                            </tr>
                        ))}
                    </Tableau>
                </div>
            )}
        </section>
    );
}