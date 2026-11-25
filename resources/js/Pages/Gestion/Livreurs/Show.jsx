import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Avatar, BoutonLien, Carte, Info, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Show({ livreur, tournees }) {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link href={route('gestion.livreurs.index')} className="text-sm text-slate-500 hover:text-slate-700 hover:underline">
                        ← Livreurs
                    </Link>

                    <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-4">
                            <Avatar prenom={livreur.prenom} nom={livreur.nom} className="h-12 w-12 text-base" />
                            <div>
                                <h2 className="text-xl font-semibold leading-tight text-slate-900">
                                    {livreur.prenom} {livreur.nom}
                                </h2>
                                <StatutBadge valeur={livreur.statut} />
                            </div>
                        </div>

                        <BoutonLien href={route('gestion.livreurs.edit', livreur.id)}>Modifier</BoutonLien>
                    </div>
                </div>
            }
        >
            <Head title={`${livreur.prenom} ${livreur.nom}`} />

            <Carte className="p-6">
                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Info libelle="Téléphone">{livreur.telephone}</Info>
                    <Info libelle="E-mail">{livreur.email}</Info>
                    <Info libelle="Véhicule">{livreur.vehicule}</Info>
                    <Info libelle="Inscrit le">{livreur.inscrit_le}</Info>
                </dl>
            </Carte>

            <div className="mb-3 mt-8 flex flex-wrap items-baseline justify-between gap-2">
                <h3 className="text-lg font-semibold text-slate-900">Tournées</h3>
                <span className="text-sm text-slate-500">{tournees.total ?? tournees.data.length} au total</span>
            </div>

            <Tableau
                entetes={[
                    { libelle: 'Tournée' },
                    { libelle: 'Créneau' },
                    { libelle: 'Colis', droite: true },
                    { libelle: 'Statut' },
                ]}
                vide={tournees.data.length === 0}
                messageVide="Aucune tournée."
            >
                {tournees.data.map((tournee) => (
                    <tr key={tournee.id} className="hover:bg-slate-50/60">
                        <td className="px-5 py-4">
                            <Link href={route('gestion.tournees.show', tournee.id)} className="font-medium text-blue-700 hover:underline">
                                {tournee.reference}
                            </Link>
                            <div className="text-xs text-slate-500">{tournee.date}</div>
                        </td>
                        <td className="px-5 py-4 text-slate-600">{tournee.creneau}</td>
                        <td className="px-5 py-4 text-right text-slate-600">{tournee.colis_count}</td>
                        <td className="px-5 py-4">
                            <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{tournee.statut}</span>
                        </td>
                    </tr>
                ))}
            </Tableau>

            <Pagination links={tournees.links} />
        </AuthenticatedLayout>
    );
}