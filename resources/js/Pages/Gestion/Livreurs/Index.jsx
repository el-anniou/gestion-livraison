import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Avatar, Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ livreurs, filtres, statuts }) {
    const [q, setQ] = useState(filtres.q ?? '');
    const [statut, setStatut] = useState(filtres.statut ?? '');

    const filtree = !!(filtres.q || filtres.statut);

    const chercher = (e) => {
        e.preventDefault();
        router.get(route('gestion.livreurs.index'), { q, statut }, { preserveState: true, replace: true });
    };

    const reinitialiser = () => {
        setQ('');
        setStatut('');
        router.get(route('gestion.livreurs.index'));
    };

    /** Consulter, modifier, supprimer : le bouton de suppression n'apparaît que si elle est possible, sinon la raison s'affiche. */
    const actions = (livreur) => (
        <div className="flex flex-wrap items-center justify-end gap-4 text-sm">
            <Link href={route('gestion.livreurs.show', livreur.id)} className="font-medium text-blue-700 hover:underline">
                Consulter
            </Link>
            <Link href={route('gestion.livreurs.edit', livreur.id)} className="font-medium text-blue-700 hover:underline">
                Modifier
            </Link>
            {livreur.raison_suppression === null || livreur.raison_suppression === undefined ? (
                <BoutonSupprimer
                    url={route('gestion.livreurs.destroy', livreur.id)}
                    confirmation={
                        'Supprimer ' + livreur.prenom + ' ' + livreur.nom + ' ? Son compte sera anonymisé et ses tournées planifiées annulées ; ses tournées terminées restent attribuées à « Compte supprimé ».'
                    }
                />
            ) : (
                <span className="max-w-[14rem] text-right text-xs text-slate-400">{livreur.raison_suppression}</span>
            )}
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Livreurs"
                    description="Les comptes des livreurs, leur véhicule et leur disponibilité."
                    actions={<BoutonLien href={route('gestion.livreurs.create')}>Nouveau livreur</BoutonLien>}
                />
            }
        >
            <Head title="Livreurs" />

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher} className="flex flex-wrap items-end gap-3">
                    <div className="min-w-[14rem] flex-1">
                        <label className="mb-1 block text-xs font-medium text-slate-500">Nom, téléphone ou n° de véhicule</label>
                        <input value={q} onChange={(e) => setQ(e.target.value)} className={CLASSE_CHAMP} placeholder="Rechercher un livreur" />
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
                        { libelle: 'Livreur' },
                        { libelle: 'Téléphone' },
                        { libelle: 'Véhicule' },
                        { libelle: 'Tournées', droite: true },
                        { libelle: 'Statut' },
                        { libelle: '' },
                    ]}
                    vide={livreurs.data.length === 0}
                    messageVide={filtree ? 'Aucun livreur ne correspond à votre recherche.' : 'Aucun livreur.'}
                >
                    {livreurs.data.map((livreur) => (
                        <tr key={livreur.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <div className="flex items-center gap-3">
                                    <Avatar prenom={livreur.prenom} nom={livreur.nom} />
                                    <Link href={route('gestion.livreurs.show', livreur.id)} className="font-medium text-slate-900 hover:text-blue-700 hover:underline">
                                        {livreur.prenom} {livreur.nom}
                                    </Link>
                                </div>
                            </td>
                            <td className="px-5 py-4 text-slate-600">{livreur.telephone}</td>
                            <td className="px-5 py-4 text-slate-600">{livreur.vehicule}</td>
                            <td className="px-5 py-4 text-right text-slate-600">{livreur.tournees_count}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={livreur.statut} />
                            </td>
                            <td className="px-5 py-4">{actions(livreur)}</td>
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {livreurs.data.map((livreur) => (
                    <Carte key={livreur.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div className="flex min-w-0 items-center gap-3">
                                <Avatar prenom={livreur.prenom} nom={livreur.nom} />
                                <div className="min-w-0">
                                    <Link href={route('gestion.livreurs.show', livreur.id)} className="font-semibold text-slate-900 hover:underline">
                                        {livreur.prenom} {livreur.nom}
                                    </Link>
                                    <p className="truncate text-xs text-slate-500">{livreur.vehicule}</p>
                                </div>
                            </div>
                            <StatutBadge valeur={livreur.statut} />
                        </div>

                        <p className="mt-3 text-sm text-slate-600">
                            {livreur.telephone} · {livreur.tournees_count} tournée{livreur.tournees_count > 1 ? 's' : ''}
                        </p>

                        <div className="mt-3 border-t border-slate-100 pt-3">{actions(livreur)}</div>
                    </Carte>
                ))}

                {livreurs.data.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        {filtree ? 'Aucun livreur ne correspond à votre recherche.' : 'Aucun livreur.'}
                    </Carte>
                )}
            </div>

            <Pagination links={livreurs.links} />
        </AuthenticatedLayout>
    );
}