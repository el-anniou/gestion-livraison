import OngletsTournees from '@/Components/OngletsTournees';
import ChampDate from '@/Components/ChampDate';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import StatutBadge from '@/Components/StatutBadge';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const VIDES = { livreur: '', statut: '', zone: '', du: '', au: '' };

export default function Index({ tournees, filtres, statuts, livreurs, zones, a_affecter_total }) {
    const [valeurs, setValeurs] = useState({ ...VIDES, ...filtres });

    const modifier = (champ) => (e) => setValeurs({ ...valeurs, [champ]: e.target.value });

    const chercher = (e) => {
        e.preventDefault();
        const renseignes = Object.fromEntries(Object.entries(valeurs).filter(([, valeur]) => valeur !== ''));
        router.get(route('gestion.tournees.index'), renseignes, { preserveState: true, replace: true });
    };

    const reinitialiser = () => {
        setValeurs({ ...VIDES });
        router.get(route('gestion.tournees.index'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Tournées</h2>
                    <Link
                        href={route('gestion.tournees.create')}
                        className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                    >
                        Nouvelle tournée
                    </Link>
                </div>
            }
        >
            <Head title="Tournées" />

            <OngletsTournees actif="tournees" aAffecter={a_affecter_total} />

            <form onSubmit={chercher} className="mb-4 flex flex-wrap items-end gap-2 rounded-lg bg-white p-4 shadow-sm">
                <div>
                    <label className="block text-xs text-gray-500">Livreur</label>
                    <SelectInput value={valeurs.livreur} onChange={modifier('livreur')}>
                        <option value="">Tous</option>
                        {livreurs.map((livreur) => (
                            <option key={livreur.id} value={livreur.id}>
                                {livreur.libelle}
                            </option>
                        ))}
                    </SelectInput>
                </div>
                <div>
                    <label className="block text-xs text-gray-500">Zone</label>
                    <SelectInput value={valeurs.zone} onChange={modifier('zone')}>
                        <option value="">Toutes</option>
                        {zones.map((zone) => (
                            <option key={zone.id} value={zone.id}>
                                {zone.nom}
                            </option>
                        ))}
                    </SelectInput>
                </div>
                <div>
                    <label className="block text-xs text-gray-500">Statut</label>
                    <SelectInput value={valeurs.statut} onChange={modifier('statut')}>
                        <option value="">Tous</option>
                        {Object.entries(statuts).map(([valeur, libelle]) => (
                            <option key={valeur} value={valeur}>
                                {libelle}
                            </option>
                        ))}
                    </SelectInput>
                </div>
                <div>
                    <label className="block text-xs text-gray-500">Du</label>
                    <ChampDate value={valeurs.du} onChange={modifier('du')} />
                </div>
                <div>
                    <label className="block text-xs text-gray-500">Au</label>
                    <ChampDate value={valeurs.au} onChange={modifier('au')} />
                </div>
                <PrimaryButton type="submit">Filtrer</PrimaryButton>
                <button type="button" onClick={reinitialiser} className="text-sm text-gray-600 hover:underline">
                    Réinitialiser
                </button>
            </form>

            <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table className="min-w-full divide-y divide-gray-200 text-sm">
                    <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                        <tr>
                            <th className="px-4 py-3">Référence</th>
                            <th className="px-4 py-3">Date</th>
                            <th className="px-4 py-3">Créneau</th>
                            <th className="px-4 py-3">Livreur</th>
                            <th className="px-4 py-3 text-right">Colis</th>
                            <th className="px-4 py-3">Statut</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {tournees.data.map((tournee) => (
                            <tr key={tournee.id}>
                                <td className="px-4 py-3 font-medium">
                                    <Link
                                        href={route('gestion.tournees.show', tournee.id)}
                                        className="text-indigo-600 hover:underline"
                                    >
                                        {tournee.reference}
                                    </Link>
                                </td>
                                <td className="px-4 py-3">{tournee.date}</td>
                                <td className="px-4 py-3">{tournee.creneau}</td>
                                <td className="px-4 py-3">{tournee.livreur}</td>
                                <td className="px-4 py-3 text-right">{tournee.colis_count}</td>
                                <td className="px-4 py-3">
                                    <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                                </td>
                            </tr>
                        ))}
                        {tournees.data.length === 0 && (
                            <tr>
                                <td colSpan="6" className="px-4 py-6 text-center text-gray-500">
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