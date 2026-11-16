import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Show({ client, commandes }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {client.prenom} {client.nom}
                    </h2>
                    <Link
                        href={route('gestion.clients.edit', client.id)}
                        className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                    >
                        Modifier
                    </Link>
                </div>
            }
        >
            <Head title={`${client.prenom} ${client.nom}`} />

            <div className="rounded-lg bg-white p-6 shadow-sm">
                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-gray-500">Téléphone</dt>
                        <dd className="font-medium text-gray-900">{client.telephone}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">E-mail</dt>
                        <dd className="font-medium text-gray-900">{client.email}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Adresse</dt>
                        <dd className="font-medium text-gray-900">{client.adresse}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Client depuis le</dt>
                        <dd className="font-medium text-gray-900">{client.cree_le}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Statut</dt>
                        <dd>
                            <StatutBadge valeur={client.statut} />
                        </dd>
                    </div>
                </dl>
            </div>

            <h3 className="mb-2 mt-8 text-lg font-semibold text-gray-800">Historique des commandes</h3>

            <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table className="min-w-full divide-y divide-gray-200 text-sm">
                    <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th className="px-4 py-3">Référence</th>
                            <th className="px-4 py-3">Date</th>
                            <th className="px-4 py-3">Zone</th>
                            <th className="px-4 py-3 text-right">Colis</th>
                            <th className="px-4 py-3 text-right">Montant</th>
                            <th className="px-4 py-3">Statut</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {commandes.data.map((commande) => (
                            <tr key={commande.id}>
                                <td className="px-4 py-3 font-medium text-gray-900">{commande.reference}</td>
                                <td className="px-4 py-3">{commande.date}</td>
                                <td className="px-4 py-3">{commande.zone}</td>
                                <td className="px-4 py-3 text-right">{commande.colis_count}</td>
                                <td className="px-4 py-3 text-right">
                                    {Number(commande.montant).toLocaleString('fr-FR')} Ar
                                </td>
                                <td className="px-4 py-3">{commande.statut}</td>
                            </tr>
                        ))}
                        {commandes.data.length === 0 && (
                            <tr>
                                <td colSpan="6" className="px-4 py-6 text-center text-gray-500">
                                    Aucune commande.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <Pagination links={commandes.links} />
        </AuthenticatedLayout>
    );
}