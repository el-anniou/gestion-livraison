import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Avatar, Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ clients, filtres, statuts }) {
    const [q, setQ] = useState(filtres.q ?? '');
    const [statut, setStatut] = useState(filtres.statut ?? '');

    const filtree = !!(filtres.q || filtres.statut);

    const chercher = (e) => {
        e.preventDefault();
        router.get(route('gestion.clients.index'), { q, statut }, { preserveState: true, replace: true });
    };

    const reinitialiser = () => {
        setQ('');
        setStatut('');
        router.get(route('gestion.clients.index'));
    };

    /** Consulter, modifier, supprimer : le bouton de suppression n'apparaît que si elle est possible, sinon la raison s'affiche. */
    const actions = (client) => (
        <div className="flex flex-wrap items-center justify-end gap-4 text-sm">
            <Link href={route('gestion.clients.show', client.id)} className="font-medium text-blue-700 hover:underline">
                Consulter
            </Link>
            <Link href={route('gestion.clients.edit', client.id)} className="font-medium text-blue-700 hover:underline">
                Modifier
            </Link>
            {client.raison_suppression === null || client.raison_suppression === undefined ? (
                <BoutonSupprimer
                    url={route('gestion.clients.destroy', client.id)}
                    confirmation={
                        'Supprimer ' + client.prenom + ' ' + client.nom + ' ? Son compte sera anonymisé et ses commandes non encore prises en charge annulées ; ses commandes livrées restent attribuées à « Compte supprimé ».'
                    }
                />
            ) : (
                <span className="max-w-[14rem] text-right text-xs text-slate-400">{client.raison_suppression}</span>
            )}
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Clients"
                    description="Les comptes clients et l'historique de leurs commandes."
                    actions={<BoutonLien href={route('gestion.clients.create')}>Nouveau client</BoutonLien>}
                />
            }
        >
            <Head title="Clients" />

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher} className="flex flex-wrap items-end gap-3">
                    <div className="min-w-[14rem] flex-1">
                        <label className="mb-1 block text-xs font-medium text-slate-500">Nom, prénom, e-mail ou téléphone</label>
                        <input value={q} onChange={(e) => setQ(e.target.value)} className={CLASSE_CHAMP} placeholder="Rechercher un client" />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-500">Statut</label>
                        <select value={statut} onChange={(e) => setStatut(e.target.value)} className={CLASSE_CHAMP}>
                            <option value="">Tous les statuts</option>
                            {Object.entries(statuts).map(([valeur, libelle]) => (
                                <option key={valeur} value={valeur}>
                                    {libelle}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Bouton type="submit">Filtrer</Bouton>
                    {filtree && (
                        <button type="button" onClick={reinitialiser} className="pb-2 text-sm text-slate-500 hover:text-slate-700 hover:underline">
                            Réinitialiser
                        </button>
                    )}
                </form>
            </Carte>

            {/* Grand écran : tableau */}
            <div className="hidden md:block">
                <Tableau
                    entetes={[
                        { libelle: 'Client' },
                        { libelle: 'Téléphone' },
                        { libelle: 'Commandes', droite: true },
                        { libelle: 'Statut' },
                        { libelle: '' },
                    ]}
                    vide={clients.data.length === 0}
                    messageVide={filtree ? 'Aucun client ne correspond à votre recherche.' : 'Aucun client.'}
                >
                    {clients.data.map((client) => (
                        <tr key={client.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <div className="flex items-center gap-3">
                                    <Avatar prenom={client.prenom} nom={client.nom} />
                                    <div className="min-w-0">
                                        <Link href={route('gestion.clients.show', client.id)} className="font-medium text-slate-900 hover:text-blue-700 hover:underline">
                                            {client.prenom} {client.nom}
                                        </Link>
                                        <div className="truncate text-xs text-slate-500">{client.email}</div>
                                    </div>
                                </div>
                            </td>
                            <td className="px-5 py-4 text-slate-600">{client.telephone}</td>
                            <td className="px-5 py-4 text-right text-slate-600">{client.commandes_count}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={client.statut} />
                            </td>
                            <td className="px-5 py-4">{actions(client)}</td>
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {clients.data.map((client) => (
                    <Carte key={client.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div className="flex min-w-0 items-center gap-3">
                                <Avatar prenom={client.prenom} nom={client.nom} />
                                <div className="min-w-0">
                                    <Link href={route('gestion.clients.show', client.id)} className="font-semibold text-slate-900 hover:underline">
                                        {client.prenom} {client.nom}
                                    </Link>
                                    <p className="truncate text-xs text-slate-500">{client.email}</p>
                                </div>
                            </div>
                            <StatutBadge valeur={client.statut} />
                        </div>

                        <p className="mt-3 text-sm text-slate-600">
                            {client.telephone} · {client.commandes_count} commande{client.commandes_count > 1 ? 's' : ''}
                        </p>

                        <div className="mt-3 border-t border-slate-100 pt-3">{actions(client)}</div>
                    </Carte>
                ))}

                {clients.data.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        {filtree ? 'Aucun client ne correspond à votre recherche.' : 'Aucun client.'}
                    </Carte>
                )}
            </div>

            <Pagination links={clients.links} />
        </AuthenticatedLayout>
    );
}