import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router } from '@inertiajs/react';

/** « 0 » devient « 0 », « 1.00 » devient « 1 », « 2.50 » devient « 2,5 ». */
const kg = (valeur) => String(Number(valeur)).replace('.', ',');

export default function Index({ tarifs, zones, filtres }) {
    const filtrer = (e) => {
        const valeur = e.target.value;

        router.get(route('admin.tarifs.index'), valeur ? { zone: valeur } : {}, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Tarifs par tranche de poids"
                    description="Chaque colis est facturé selon sa tranche de poids (borne haute incluse : 1 kg appartient à la tranche « 0 – 1 kg »)."
                    actions={<BoutonLien href={route('admin.tarifs.create')}>Nouvelle tranche</BoutonLien>}
                />
            }
        >
            <Head title="Tarifs" />

            <div className="mb-4 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
                <p className="font-medium">Comment les tranches s'appliquent</p>
                <ul className="mt-1 list-inside list-disc space-y-0.5 text-blue-800">
                    <li>Les tranches <strong>générales</strong> valent pour toutes les zones.</li>
                    <li>Une zone qui a ses <strong>propres tranches</strong> actives les utilise à la place des tranches générales.</li>
                    <li>Au-delà de la dernière tranche, le supplément par kilo entamé se règle dans <strong>Paramètres</strong>.</li>
                </ul>
            </div>

            <Carte className="mb-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <label htmlFor="zone" className="text-sm font-medium text-slate-700">
                        Afficher
                    </label>
                    <select id="zone" value={filtres.zone ?? ''} onChange={filtrer} className={CLASSE_CHAMP + ' max-w-xs'}>
                        <option value="">Toutes les tranches</option>
                        <option value="generale">Tranches générales</option>
                        {zones.map((zone) => (
                            <option key={zone.id} value={zone.id}>
                                {zone.nom}
                            </option>
                        ))}
                    </select>
                </div>
            </Carte>

            <Tableau
                entetes={[
                    { libelle: 'Zone' },
                    { libelle: 'Tranche de poids' },
                    { libelle: 'Prix par colis', droite: true },
                    { libelle: 'Statut' },
                    { libelle: '' },
                ]}
                vide={tarifs.data.length === 0}
                messageVide="Aucune tranche de tarif."
            >
                {tarifs.data.map((tarif) => (
                    <tr key={tarif.id} className="hover:bg-slate-50/60">
                        <td className="px-5 py-4">
                            {tarif.zone ? (
                                <span className="font-medium text-slate-900">{tarif.zone.nom}</span>
                            ) : (
                                <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    Générale
                                </span>
                            )}
                        </td>
                        <td className="px-5 py-4">
                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-800">
                                {kg(tarif.poids_min)} – {kg(tarif.poids_max)} kg
                            </span>
                        </td>
                        <td className="px-5 py-4 text-right font-medium text-slate-900">{ar(tarif.prix)}</td>
                        <td className="px-5 py-4">
                            <StatutBadge valeur={tarif.actif ? 'ACTIF' : 'INACTIF'} />
                        </td>
                        <td className="px-5 py-4">
                            <div className="flex items-center justify-end gap-4">
                                <Link href={route('admin.tarifs.edit', tarif.id)} className="font-medium text-blue-700 hover:underline">
                                    Modifier
                                </Link>
                                <BoutonSupprimer
                                    url={route('admin.tarifs.destroy', tarif.id)}
                                    confirmation="Supprimer cette tranche ? Les commandes déjà passées ne changent pas."
                                />
                            </div>
                        </td>
                    </tr>
                ))}
            </Tableau>

            <Pagination links={tarifs.links} />
        </AuthenticatedLayout>
    );
}