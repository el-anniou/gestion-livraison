import ChampDate from '@/Components/ChampDate';
import OngletsTournees from '@/Components/OngletsTournees';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

// Les seuls champs de filtre de la liste : rien d'autre n'est jamais renvoyé au serveur
const CHAMPS = ['livreur', 'statut', 'zone', 'du', 'au'];
const VIDES = Object.fromEntries(CHAMPS.map((champ) => [champ, '']));
const retenir = (filtres) => Object.fromEntries(CHAMPS.map((champ) => [champ, filtres[champ] ?? '']));

export default function Index({ tournees, filtres, statuts, livreurs, zones, a_affecter_total }) {
    const [valeurs, setValeurs] = useState({ ...VIDES, ...retenir(filtres) });

    const filtree = CHAMPS.some((champ) => filtres[champ]);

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
                <EnTete
                    titre="Tournées"
                    description="Les tournées de livraison et leurs livreurs. Les commandes prêtes à partir s'affectent depuis l'onglet « Commandes à affecter »."
                    actions={<BoutonLien href={route('gestion.tournees.create')}>Nouvelle tournée</BoutonLien>}
                />
            }
        >
            <Head title="Tournées" />

            <OngletsTournees actif="tournees" aAffecter={a_affecter_total} />

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher}>
                    <div className="flex flex-wrap items-end gap-3">
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Livreur</label>
                            <select value={valeurs.livreur} onChange={modifier('livreur')} className={CLASSE_CHAMP}>
                                <option value="">Tous</option>
                                {livreurs.map((livreur) => (
                                    <option key={livreur.id} value={livreur.id}>
                                        {livreur.libelle}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Zone</label>
                            <select value={valeurs.zone} onChange={modifier('zone')} className={CLASSE_CHAMP}>
                                <option value="">Toutes</option>
                                {zones.map((zone) => (
                                    <option key={zone.id} value={zone.id}>
                                        {zone.nom}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Statut</label>
                            <select value={valeurs.statut} onChange={modifier('statut')} className={CLASSE_CHAMP}>
                                <option value="">Tous</option>
                                {Object.entries(statuts).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Du</label>
                            <ChampDate value={valeurs.du} onChange={modifier('du')} />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Au</label>
                            <ChampDate value={valeurs.au} onChange={modifier('au')} />
                        </div>
                        <Bouton type="submit">Filtrer</Bouton>
                        {filtree && (
                            <button type="button" onClick={reinitialiser} className="pb-2 text-sm text-slate-500 hover:text-slate-700 hover:underline">
                                Réinitialiser
                            </button>
                        )}
                    </div>
                </form>
            </Carte>

            {/* Grand écran : tableau */}
            <div className="hidden md:block">
                <Tableau
                    entetes={[
                        { libelle: 'Tournée' },
                        { libelle: 'Date' },
                        { libelle: 'Créneau' },
                        { libelle: 'Livreur' },
                        { libelle: 'Colis', droite: true },
                        { libelle: 'Statut' },
                    ]}
                    vide={tournees.data.length === 0}
                    messageVide={filtree ? 'Aucune tournée ne correspond à votre recherche.' : 'Aucune tournée.'}
                >
                    {tournees.data.map((tournee) => (
                        <tr key={tournee.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <Link href={route('gestion.tournees.show', tournee.id)} className="font-medium text-blue-700 hover:underline">
                                    {tournee.reference}
                                </Link>
                            </td>
                            <td className="px-5 py-4 text-slate-600">{tournee.date}</td>
                            <td className="px-5 py-4 text-slate-600">{tournee.creneau}</td>
                            <td className="px-5 py-4 text-slate-900">{tournee.livreur}</td>
                            <td className="px-5 py-4 text-right text-slate-600">{tournee.colis_count}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                            </td>
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {tournees.data.map((tournee) => (
                    <Carte key={tournee.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <Link href={route('gestion.tournees.show', tournee.id)} className="font-semibold text-blue-700 hover:underline">
                                    {tournee.reference}
                                </Link>
                                <p className="text-sm text-slate-600">
                                    {tournee.date} · {tournee.creneau}
                                </p>
                            </div>
                            <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                        </div>
                        <p className="mt-3 text-sm text-slate-900">
                            {tournee.livreur} <span className="text-slate-500">· {tournee.colis_count} colis</span>
                        </p>
                    </Carte>
                ))}

                {tournees.data.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        {filtree ? 'Aucune tournée ne correspond à votre recherche.' : 'Aucune tournée.'}
                    </Carte>
                )}
            </div>

            <Pagination links={tournees.links} />
        </AuthenticatedLayout>
    );
}