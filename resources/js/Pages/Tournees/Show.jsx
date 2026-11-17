import BoutonSupprimer from '@/Components/BoutonSupprimer';
import StatutBadge from '@/Components/StatutBadge';
import { Avatar, BoutonLien, Carte } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

function Info({ libelle, children }) {
    return (
        <div>
            <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{libelle}</dt>
            <dd className="mt-0.5 text-sm font-medium text-slate-900">{children}</dd>
        </div>
    );
}

export default function Show({ tournee, commandes, droits }) {
    const { errors } = usePage().props;
    const messages = Object.values(errors).filter((message) => typeof message === 'string');

    const annuler = () => {
        if (window.confirm('Annuler cette tournée ? Ses commandes redeviendront disponibles pour une autre tournée.')) {
            router.post(route('gestion.tournees.annuler', tournee.id), {}, { preserveScroll: true });
        }
    };

    const retirer = (commande) => {
        if (window.confirm('Retirer ' + commande.reference + ' de la tournée, avec tous ses colis ?')) {
            router.delete(route('gestion.tournees.commandes.retirer', [tournee.id, commande.id]), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link href={route('gestion.tournees.index')} className="text-sm text-slate-500 hover:text-slate-700 hover:underline">
                        ← Tournées
                    </Link>

                    <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <h2 className="text-xl font-semibold leading-tight text-slate-900">{tournee.reference}</h2>
                            <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {droits.ajouter && (
                                <BoutonLien href={route('gestion.affectation.index', { tournee: tournee.id })}>Ajouter des commandes</BoutonLien>
                            )}
                            {droits.modifier && (
                                <BoutonLien href={route('gestion.tournees.edit', tournee.id)} variante="secondaire">
                                    Modifier
                                </BoutonLien>
                            )}
                            {droits.annuler && (
                                <button
                                    type="button"
                                    onClick={annuler}
                                    className="inline-flex items-center rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-600"
                                >
                                    Annuler la tournée
                                </button>
                            )}
                            {droits.supprimer && (
                                <BoutonSupprimer
                                    url={route('gestion.tournees.destroy', tournee.id)}
                                    confirmation="Supprimer cette tournée ? Ses affectations disparaissent, les colis ne sont pas touchés."
                                />
                            )}
                        </div>
                    </div>
                </div>
            }
        >
            <Head title={tournee.reference} />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            <Carte className="p-6">
                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Info libelle="Livreur">
                        <span className="flex items-center gap-3">
                            <Avatar prenom={tournee.livreur.nom.split(' ')[0]} nom={tournee.livreur.nom.split(' ').slice(1).join(' ')} className="h-9 w-9" />
                            <span>
                                <Link href={route('gestion.livreurs.show', tournee.livreur.id)} className="text-blue-700 hover:underline">
                                    {tournee.livreur.nom}
                                </Link>
                                <span className="block text-xs font-normal text-slate-500">
                                    {tournee.livreur.telephone} · {tournee.livreur.statut_libelle}
                                </span>
                            </span>
                        </span>
                    </Info>
                    <Info libelle="Date">{tournee.date}</Info>
                    <Info libelle="Créneau">{tournee.creneau}</Info>
                    <Info libelle="Créée par">{tournee.cree_par}</Info>
                </dl>
            </Carte>

            <div className="mb-3 mt-8 flex flex-wrap items-baseline justify-between gap-2">
                <h3 className="text-lg font-semibold text-slate-900">Commandes de la tournée ({commandes.length})</h3>
                <span className="text-sm text-slate-500">{tournee.nombre_colis} colis</span>
            </div>

            <div className="space-y-3">
                {commandes.map((commande) => (
                    <Carte key={commande.id} className="p-5">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <Link href={route('commandes.show', commande.id)} className="font-semibold text-blue-700 hover:underline">
                                    {commande.reference}
                                </Link>
                                <p className="text-sm text-slate-600">
                                    {commande.client} · {commande.zone}
                                </p>
                                <p className="text-sm text-slate-500">{commande.adresse}</p>
                            </div>

                            {droits.gerer && (
                                <button type="button" onClick={() => retirer(commande)} className="text-sm font-medium text-red-600 hover:underline">
                                    Retirer la commande
                                </button>
                            )}
                        </div>

                        <ul className="mt-4 divide-y divide-slate-100 text-sm">
                            {commande.colis.map((c) => (
                                <li key={c.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                    <span className="min-w-0">
                                        <span className="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">
                                            {c.ordre}
                                        </span>
                                        <Link href={route('colis.show', c.id)} className="font-medium text-blue-700 hover:underline">
                                            {c.reference}
                                        </Link>{' '}
                                        <span className="text-slate-500">
                                            {c.description} · {Number(c.poids)} kg
                                        </span>
                                    </span>
                                    <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                                </li>
                            ))}
                        </ul>
                    </Carte>
                ))}

                {commandes.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        Aucune commande dans cette tournée.
                        {droits.ajouter && (
                            <>
                                {' '}
                                <Link href={route('gestion.affectation.index', { tournee: tournee.id })} className="font-medium text-blue-700 hover:underline">
                                    Ajouter des commandes
                                </Link>
                            </>
                        )}
                    </Carte>
                )}
            </div>
        </AuthenticatedLayout>
    );
}