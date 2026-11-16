import BoutonSupprimer from '@/Components/BoutonSupprimer';
import StatutBadge from '@/Components/StatutBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

const BOUTON = 'rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white ';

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
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-3">
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">{tournee.reference}</h2>
                        <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {droits.ajouter && (
                            <Link
                                href={route('gestion.affectation.index', { tournee: tournee.id })}
                                className={BOUTON + 'bg-indigo-700 hover:bg-indigo-600'}
                            >
                                Ajouter des commandes
                            </Link>
                        )}
                        {droits.modifier && (
                            <Link
                                href={route('gestion.tournees.edit', tournee.id)}
                                className={BOUTON + 'bg-gray-800 hover:bg-gray-700'}
                            >
                                Modifier
                            </Link>
                        )}
                        {droits.annuler && (
                            <button onClick={annuler} className={BOUTON + 'bg-red-700 hover:bg-red-600'}>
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
            }
        >
            <Head title={tournee.reference} />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-md bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            <div className="rounded-lg bg-white p-6 shadow-sm">
                <dl className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt className="text-gray-500">Livreur</dt>
                        <dd className="font-medium text-gray-900">
                            <Link href={route('gestion.livreurs.show', tournee.livreur.id)} className="text-indigo-600 hover:underline">
                                {tournee.livreur.nom}
                            </Link>
                            <div className="text-xs font-normal text-gray-500">
                                {tournee.livreur.telephone} · {tournee.livreur.statut_libelle}
                            </div>
                        </dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Date</dt>
                        <dd className="font-medium text-gray-900">{tournee.date}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Créneau</dt>
                        <dd className="font-medium text-gray-900">{tournee.creneau}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Créée par</dt>
                        <dd className="font-medium text-gray-900">{tournee.cree_par}</dd>
                    </div>
                </dl>
            </div>

            <h3 className="mb-2 mt-8 text-lg font-semibold text-gray-800">
                Commandes de la tournée ({commandes.length}) · {tournee.nombre_colis} colis
            </h3>

            <div className="space-y-3">
                {commandes.map((commande) => (
                    <div key={commande.id} className="rounded-lg bg-white p-4 shadow-sm">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <Link href={route('commandes.show', commande.id)} className="font-semibold text-indigo-600 hover:underline">
                                    {commande.reference}
                                </Link>
                                <div className="text-sm text-gray-600">
                                    {commande.client} · {commande.zone}
                                </div>
                                <div className="text-sm text-gray-600">{commande.adresse}</div>
                            </div>
                            {droits.gerer && (
                                <button onClick={() => retirer(commande)} className="text-sm text-red-600 hover:underline">
                                    Retirer la commande
                                </button>
                            )}
                        </div>

                        <ul className="mt-3 divide-y divide-gray-100 text-sm">
                            {commande.colis.map((c) => (
                                <li key={c.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span>
                                        <span className="text-gray-500">{c.ordre}.</span>{' '}
                                        <Link href={route('colis.show', c.id)} className="font-medium text-indigo-600 hover:underline">
                                            {c.reference}
                                        </Link>{' '}
                                        <span className="text-gray-500">
                                            {c.description} · {Number(c.poids)} kg
                                        </span>
                                    </span>
                                    <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}

                {commandes.length === 0 && (
                    <div className="rounded-lg bg-white p-6 text-center text-gray-500 shadow-sm">
                        Aucune commande dans cette tournée.
                        {droits.ajouter && (
                            <>
                                {' '}
                                <Link
                                    href={route('gestion.affectation.index', { tournee: tournee.id })}
                                    className="text-indigo-600 hover:underline"
                                >
                                    Ajouter des commandes
                                </Link>
                            </>
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}