import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Stat, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ zones, filtres }) {
    const [q, setQ] = useState(filtres.q ?? '');

    const chercher = (e) => {
        e.preventDefault();
        router.get(route('admin.zones.index'), q ? { q } : {}, { preserveState: true, replace: true });
    };

    const actives = zones.data.filter((zone) => zone.statut === 'ACTIF');
    const tarifs = actives.map((zone) => Number(zone.tarif_base));

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Zones de livraison"
                    description="Les arrondissements d'Antananarivo. Le tarif de base d'une zone est compté une fois par commande, avant les tranches de poids."
                    actions={<BoutonLien href={route('admin.zones.create')}>Nouvelle zone</BoutonLien>}
                />
            }
        >
            <Head title="Zones" />

            <div className="mb-6 grid gap-4 sm:grid-cols-3">
                <Stat libelle="Zones" valeur={zones.total} detail="au total" />
                <Stat libelle="Zones actives" valeur={actives.length} detail="proposées aux commandes" ton="vert" />
                <Stat
                    libelle="Tarif de base"
                    valeur={tarifs.length ? ar(Math.min(...tarifs)) : '—'}
                    detail={tarifs.length ? 'jusqu\'à ' + ar(Math.max(...tarifs)) : 'aucune zone active'}
                    ton="ardoise"
                />
            </div>

            <Carte className="mb-4 p-4">
                <form onSubmit={chercher} className="flex flex-wrap items-center gap-3">
                    <input
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Rechercher une zone"
                        className={CLASSE_CHAMP + ' max-w-xs'}
                    />
                    <Bouton type="submit">Rechercher</Bouton>
                    {filtres.q && (
                        <button
                            type="button"
                            onClick={() => {
                                setQ('');
                                router.get(route('admin.zones.index'));
                            }}
                            className="text-sm text-slate-500 hover:text-slate-700 hover:underline"
                        >
                            Réinitialiser
                        </button>
                    )}
                </form>
            </Carte>

            <Tableau
                entetes={[
                    { libelle: 'Zone' },
                    { libelle: 'Tarif de base', droite: true },
                    { libelle: 'Commandes', droite: true },
                    { libelle: 'Statut' },
                    { libelle: '' },
                ]}
                vide={zones.data.length === 0}
                messageVide="Aucune zone."
            >
                {zones.data.map((zone) => (
                    <tr key={zone.id} className="hover:bg-slate-50/60">
                        <td className="px-5 py-4">
                            <div className="font-medium text-slate-900">{zone.nom}</div>
                            {zone.description && <div className="mt-0.5 max-w-lg text-xs text-slate-500">{zone.description}</div>}
                        </td>
                        <td className="px-5 py-4 text-right font-medium text-slate-900">{ar(zone.tarif_base)}</td>
                        <td className="px-5 py-4 text-right text-slate-600">{zone.commandes_count}</td>
                        <td className="px-5 py-4">
                            <StatutBadge valeur={zone.statut} />
                        </td>
                        <td className="px-5 py-4">
                            <div className="flex items-center justify-end gap-4">
                                <Link href={route('admin.zones.edit', zone.id)} className="font-medium text-blue-700 hover:underline">
                                    Modifier
                                </Link>
                                {zone.commandes_count === 0 && (
                                    <BoutonSupprimer
                                        url={route('admin.zones.destroy', zone.id)}
                                        confirmation={'Supprimer ' + zone.nom + ' et ses tarifs propres ?'}
                                    />
                                )}
                            </div>
                        </td>
                    </tr>
                ))}
            </Tableau>

            <Pagination links={zones.links} />
        </AuthenticatedLayout>
    );
}