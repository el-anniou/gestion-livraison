import ActionsColis from '@/Components/ActionsColis';
import BoutonSupprimer from '@/Components/BoutonSupprimer';
import PaiementsCommande from '@/Components/PaiementsCommande';
import StatutBadge from '@/Components/StatutBadge';
import SuiviCommande from '@/Components/SuiviCommande';
import { Carte, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router, usePage } from '@inertiajs/react';

const BOUTON = 'inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm transition ';

/** Une paire libellé / valeur de la carte d'informations. */
function Info({ libelle, children }) {
    return (
        <div>
            <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{libelle}</dt>
            <dd className="mt-0.5 text-sm font-medium text-slate-900">{children}</dd>
        </div>
    );
}

export default function Show({ commande, colis, detail, paiements, modes, reglement, personnel, droits }) {
    const { errors } = usePage().props;
    const messages = Object.values(errors).filter((message) => typeof message === 'string');

    const confirmer = () => router.post(route('commandes.confirmer', commande.id), {}, { preserveScroll: true });

    const avancerTous = () => router.post(route('commandes.avancer', commande.id), {}, { preserveScroll: true });

    const annuler = () => {
        if (window.confirm('Annuler cette commande et tous ses colis ? Cette action est définitive.')) {
            router.post(route('commandes.annuler', commande.id), {}, { preserveScroll: true });
        }
    };

    const annulee = commande.statut === 'ANNULEE';

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link href={route('commandes.index')} className="text-sm text-slate-500 hover:text-slate-700 hover:underline">
                        ← {personnel ? 'Commandes' : 'Mes commandes'}
                    </Link>

                    <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <h2 className="text-xl font-semibold leading-tight text-slate-900">{commande.reference}</h2>
                            <StatutBadge valeur={commande.statut} libelle={commande.statut_libelle} />
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {droits.confirmer && (
                                <button onClick={confirmer} className={BOUTON + 'bg-green-700 hover:bg-green-600'}>
                                    Confirmer
                                </button>
                            )}
                            {droits.modifier && (
                                <Link href={route('commandes.edit', commande.id)} className={BOUTON + 'bg-slate-800 hover:bg-slate-700'}>
                                    Modifier
                                </Link>
                            )}
                            {droits.annuler && (
                                <button onClick={annuler} className={BOUTON + 'bg-red-700 hover:bg-red-600'}>
                                    Annuler la commande
                                </button>
                            )}
                            {droits.supprimer && (
                                <BoutonSupprimer
                                    url={route('commandes.destroy', commande.id)}
                                    confirmation="Supprimer définitivement cette commande vide ?"
                                />
                            )}
                        </div>
                    </div>
                </div>
            }
        >
            <Head title={commande.reference} />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            {/* Avancement */}
            <Carte className="p-6">
                {annulee ? (
                    <p className="text-center font-medium text-red-700">Cette commande est annulée.</p>
                ) : (
                    <SuiviCommande statut={commande.statut} />
                )}
            </Carte>

            <div className="mt-6 grid gap-6 lg:grid-cols-3">
                <Carte className="p-6 lg:col-span-2">
                    <h3 className="font-semibold text-slate-900">Livraison</h3>

                    <dl className="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        {personnel && (
                            <Info libelle="Client">
                                <Link href={route('gestion.clients.show', commande.client.id)} className="text-blue-700 hover:underline">
                                    {commande.client.nom}
                                </Link>
                                <span className="block text-xs font-normal text-slate-500">{commande.client.telephone}</span>
                            </Info>
                        )}
                        <Info libelle="Date de la commande">{commande.date}</Info>
                        <Info libelle="Adresse de livraison">{commande.adresse_destination}</Info>
                        <Info libelle="Zone">{commande.zone}</Info>
                        <Info libelle="Prise en charge">{commande.adresse_depart}</Info>
                        <Info libelle="Type de livraison">
                            {commande.type_livraison} · priorité {commande.priorite.toLowerCase()}
                        </Info>
                        {personnel && <Info libelle="Saisie par">{commande.cree_par}</Info>}
                    </dl>
                </Carte>

                <Carte className="p-6">
                    <h3 className="font-semibold text-slate-900">Montant</h3>

                    <p className="mt-3 text-3xl font-semibold text-slate-900">
                        {commande.montant > 0 ? ar(commande.montant) : '—'}
                    </p>

                    {commande.montant === 0 && (
                        <p className="mt-1 text-sm text-slate-500">Calculé par l'agence à l'enregistrement des colis.</p>
                    )}

                    <div className="mt-4">
                        <StatutBadge valeur={reglement.valeur} libelle={reglement.libelle} />
                    </div>

                    {personnel && commande.montant > 0 && !detail && (
                        <p className="mt-3 text-xs text-slate-500">Détail indisponible : le montant a été figé avant un changement de grille.</p>
                    )}
                </Carte>
            </div>

            {/* Colis */}
            <div className="mb-3 mt-8 flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-lg font-semibold text-slate-900">Colis ({colis.length})</h3>

                <div className="flex flex-wrap items-center gap-3">
                    {droits.avancer_tous && (
                        <button type="button" onClick={avancerTous} className={BOUTON + 'bg-blue-800 hover:bg-blue-700'}>
                            Tout passer à : {droits.cible_groupee}
                        </button>
                    )}
                    {droits.modifier && (
                        <Link href={route('commandes.colis.create', commande.id)} className="text-sm font-medium text-blue-700 hover:underline">
                            + Ajouter un colis
                        </Link>
                    )}
                </div>
            </div>

            {personnel ? (
                <Tableau
                    entetes={[
                        { libelle: 'Colis' },
                        { libelle: 'Poids', droite: true },
                        { libelle: 'Fragile' },
                        { libelle: 'Statut' },
                        { libelle: 'Actions', droite: true },
                    ]}
                    vide={colis.length === 0}
                    messageVide="Aucun colis : ajoutez-en avant de confirmer la commande."
                >
                    {colis.map((c) => (
                        <tr key={c.id}>
                            <td className="px-5 py-4">
                                <Link href={route('colis.show', c.id)} className="font-medium text-blue-700 hover:underline">
                                    {c.reference}
                                </Link>
                                <div className="text-xs text-slate-500">{c.description}</div>
                            </td>
                            <td className="px-5 py-4 text-right text-slate-600">{Number(c.poids)} kg</td>
                            <td className="px-5 py-4 text-slate-600">{c.fragile ? 'Oui' : 'Non'}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                            </td>
                            <td className="px-5 py-4">
                                <ActionsColis colis={c} />
                            </td>
                        </tr>
                    ))}
                </Tableau>
            ) : (
                <div className="space-y-3">
                    {colis.map((c) => (
                        <Carte key={c.id} className="p-4">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <Link href={route('colis.show', c.id)} className="font-semibold text-blue-700 hover:underline">
                                        {c.reference}
                                    </Link>
                                    <p className="text-sm text-slate-600">{c.description}</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {Number(c.poids)} kg{c.fragile ? ' · Fragile' : ''}
                                    </p>
                                </div>
                                <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                            </div>
                        </Carte>
                    ))}

                    {colis.length === 0 && (
                        <Carte className="p-8 text-center text-slate-500">
                            Aucun colis pour l'instant : l'agence les enregistrera à la prise en charge de vos marchandises.
                        </Carte>
                    )}
                </div>
            )}

            {detail && (
                <section className="mt-8">
                    <h3 className="mb-3 text-lg font-semibold text-slate-900">Détail du calcul</h3>
                    <Carte className="p-5">
                        <table className="min-w-full text-sm">
                            <tbody className="divide-y divide-slate-100">
                                {detail.lignes.map((ligne, i) => (
                                    <tr key={i}>
                                        <td className="py-2 text-slate-700">{ligne.libelle}</td>
                                        <td className="py-2 text-right text-slate-900">{ar(ligne.montant)}</td>
                                    </tr>
                                ))}
                                <tr>
                                    <td className="py-2 font-semibold text-slate-900">Total</td>
                                    <td className="py-2 text-right font-semibold text-slate-900">{ar(commande.montant)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Carte>
                </section>
            )}

            <PaiementsCommande
                commande={commande}
                paiements={paiements}
                modes={modes}
                reglement={reglement}
                droits={droits}
            />
        </AuthenticatedLayout>
    );
}