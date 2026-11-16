import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import StatutBadge from '@/Components/StatutBadge';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ livreurs, filtres, statuts }) {
    const [q, setQ] = useState(filtres.q ?? '');
    const [statut, setStatut] = useState(filtres.statut ?? '');

    const chercher = (e) => {
        e.preventDefault();
        router.get(route('gestion.livreurs.index'), { q, statut }, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Livreurs</h2>
                    <Link
                        href={route('gestion.livreurs.create')}
                        className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                    >
                        Nouveau livreur
                    </Link>
                </div>
            }
        >
            <Head title="Livreurs" />

            <form onSubmit={chercher} className="mb-4 flex flex-wrap gap-2">
                <TextInput
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder="Nom, téléphone ou n° de véhicule"
                    className="block w-72"
                />
                <SelectInput value={statut} onChange={(e) => setStatut(e.target.value)}>
                    <option value="">Tous les statuts</option>
                    {Object.entries(statuts).map(([valeur, libelle]) => (
                        <option key={valeur} value={valeur}>
                            {libelle}
                        </option>
                    ))}
                </SelectInput>
                <PrimaryButton type="submit">Filtrer</PrimaryButton>
            </form>

            <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table className="min-w-full divide-y divide-gray-200 text-sm">
                    <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th className="px-4 py-3">Livreur</th>
                            <th className="px-4 py-3">Téléphone</th>
                            <th className="px-4 py-3">Véhicule</th>
                            <th className="px-4 py-3 text-right">Tournées</th>
                            <th className="px-4 py-3">Statut</th>
                            <th className="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {livreurs.data.map((livreur) => (
                            <tr key={livreur.id}>
                                <td className="px-4 py-3 font-medium text-gray-900">
                                    <Link href={route('gestion.livreurs.show', livreur.id)} className="hover:underline">
                                        {livreur.prenom} {livreur.nom}
                                    </Link>
                                </td>
                                <td className="px-4 py-3">{livreur.telephone}</td>
                                <td className="px-4 py-3">{livreur.vehicule}</td>
                                <td className="px-4 py-3 text-right">{livreur.tournees_count}</td>
                                <td className="px-4 py-3">
                                    <StatutBadge valeur={livreur.statut} />
                                </td>
                                <td className="space-x-3 px-4 py-3 text-right">
                                    <Link
                                        href={route('gestion.livreurs.show', livreur.id)}
                                        className="text-indigo-600 hover:underline"
                                    >
                                        Consulter
                                    </Link>
                                    <Link
                                        href={route('gestion.livreurs.edit', livreur.id)}
                                        className="text-indigo-600 hover:underline"
                                    >
                                        Modifier
                                    </Link>
                                    {livreur.raison_suppression === null ? (
                                        <BoutonSupprimer
                                            url={route('gestion.livreurs.destroy', livreur.id)}
                                            confirmation={'Supprimer ' + livreur.prenom + ' ' + livreur.nom + ' ? Son compte sera anonymisé et ses tournées planifiées annulées ; ses tournées terminées restent attribuées à « Compte supprimé ».'}
                                        />
                                    ) : (
                                        <span className="max-w-xs text-xs text-gray-400">{livreur.raison_suppression}</span>
                                    )}
                                </td>
                            </tr>
                        ))}
                        {livreurs.data.length === 0 && (
                            <tr>
                                <td colSpan="6" className="px-4 py-6 text-center text-gray-500">
                                    Aucun livreur.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <Pagination links={livreurs.links} />
        </AuthenticatedLayout>
    );
}