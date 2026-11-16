import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import StatutBadge from '@/Components/StatutBadge';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ clients, filtres, statuts }) {
    const [q, setQ] = useState(filtres.q ?? '');
    const [statut, setStatut] = useState(filtres.statut ?? '');

    const chercher = (e) => {
        e.preventDefault();
        router.get(route('gestion.clients.index'), { q, statut }, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Clients</h2>
                    <Link
                        href={route('gestion.clients.create')}
                        className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                    >
                        Nouveau client
                    </Link>
                </div>
            }
        >
            <Head title="Clients" />

            <form onSubmit={chercher} className="mb-4 flex flex-wrap gap-2">
                <TextInput
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder="Nom, prénom, e-mail ou téléphone"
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
                            <th className="px-4 py-3">Client</th>
                            <th className="px-4 py-3">Téléphone</th>
                            <th className="px-4 py-3">E-mail</th>
                            <th className="px-4 py-3 text-right">Commandes</th>
                            <th className="px-4 py-3">Statut</th>
                            <th className="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {clients.data.map((client) => (
                            <tr key={client.id}>
                                <td className="px-4 py-3 font-medium text-gray-900">
                                    <Link href={route('gestion.clients.show', client.id)} className="hover:underline">
                                        {client.prenom} {client.nom}
                                    </Link>
                                </td>
                                <td className="px-4 py-3">{client.telephone}</td>
                                <td className="px-4 py-3 text-gray-600">{client.email}</td>
                                <td className="px-4 py-3 text-right">{client.commandes_count}</td>
                                <td className="px-4 py-3">
                                    <StatutBadge valeur={client.statut} />
                                </td>
                                <td className="space-x-3 px-4 py-3 text-right">
                                    <Link
                                        href={route('gestion.clients.show', client.id)}
                                        className="text-indigo-600 hover:underline"
                                    >
                                        Consulter
                                    </Link>
                                    <Link
                                        href={route('gestion.clients.edit', client.id)}
                                        className="text-indigo-600 hover:underline"
                                    >
                                        Modifier
                                    </Link>
                                    {client.raison_suppression === null ? (
                                        <BoutonSupprimer
                                            url={route('gestion.clients.destroy', client.id)}
                                            confirmation={'Supprimer ' + client.prenom + ' ' + client.nom + ' ? Son compte sera anonymisé et ses commandes non encore prises en charge annulées ; ses commandes livrées restent attribuées à « Compte supprimé ».'}
                                        />
                                    ) : (
                                        <span className="max-w-xs text-xs text-gray-400">{client.raison_suppression}</span>
                                    )}
                                </td>
                            </tr>
                        ))}
                        {clients.data.length === 0 && (
                            <tr>
                                <td colSpan="6" className="px-4 py-6 text-center text-gray-500">
                                    Aucun client.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <Pagination links={clients.links} />
        </AuthenticatedLayout>
    );
}