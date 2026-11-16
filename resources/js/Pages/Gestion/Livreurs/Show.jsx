import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Show({ livreur, tournees }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {livreur.prenom} {livreur.nom}
                    </h2>
                    <Link
                        href={route('gestion.livreurs.edit', livreur.id)}
                        className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                    >
                        Modifier
                    </Link>
                </div>
            }
        >
            <Head title={`${livreur.prenom} ${livreur.nom}`} />

            <div className="rounded-lg bg-white p-6 shadow-sm">
                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-gray-500">Téléphone</dt>
                        <dd className="font-medium text-gray-900">{livreur.telephone}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">E-mail</dt>
                        <dd className="font-medium text-gray-900">{livreur.email}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Véhicule</dt>
                        <dd className="font-medium text-gray-900">{livreur.vehicule}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Inscrit le</dt>
                        <dd className="font-medium text-gray-900">{livreur.inscrit_le}</dd>
                    </div>
                    <div>
                        <dt className="text-gray-500">Statut</dt>
                        <dd>
                            <StatutBadge valeur={livreur.statut} />
                        </dd>
                    </div>
                </dl>
            </div>

            <h3 className="mb-2 mt-8 text-lg font-semibold text-gray-800">Tournées</h3>

            <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table className="min-w-full divide-y divide-gray-200 text-sm">
                    <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th className="px-4 py-3">Référence</th>
                            <th className="px-4 py-3">Date</th>
                            <th className="px-4 py-3">Créneau</th>
                            <th className="px-4 py-3 text-right">Colis</th>
                            <th className="px-4 py-3">Statut</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {tournees.data.map((tournee) => (
                            <tr key={tournee.id}>
                                <td className="px-4 py-3 font-medium text-gray-900">{tournee.reference}</td>
                                <td className="px-4 py-3">{tournee.date}</td>
                                <td className="px-4 py-3">{tournee.creneau}</td>
                                <td className="px-4 py-3 text-right">{tournee.colis_count}</td>
                                <td className="px-4 py-3">{tournee.statut}</td>
                            </tr>
                        ))}
                        {tournees.data.length === 0 && (
                            <tr>
                                <td colSpan="5" className="px-4 py-6 text-center text-gray-500">
                                    Aucune tournée.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <Pagination links={tournees.links} />
        </AuthenticatedLayout>
    );
}