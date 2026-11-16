import ChampDate from '@/Components/ChampDate';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Bouton, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const CHAMPS = ['reference', 'client', 'telephone', 'statut', 'du', 'au'];
const VIDES = Object.fromEntries(CHAMPS.map((champ) => [champ, '']));
const retenir = (filtres) => Object.fromEntries(CHAMPS.map((champ) => [champ, filtres[champ] ?? '']));

const ONGLET = 'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-medium transition ';
const ONGLET_ACTIF = 'bg-blue-800 text-white shadow-sm';
const ONGLET_INACTIF = 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';
const ONGLET_ALERTE = 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-200 hover:bg-red-100';

// Chaque onglet correspond à une situation de colis ; « Échecs » est signalé en rouge quand il y en a
const ONGLETS = [
    { cle: null, compteur: 'tous', libelle: 'Tous' },
    { cle: 'en_cours', compteur: 'en_cours', libelle: 'En cours' },
    { cle: 'echecs', compteur: 'echecs', libelle: 'Échecs de livraison', alerte: true },
    { cle: 'livres', compteur: 'livres', libelle: 'Livrés' },
    { cle: 'annules', compteur: 'annules', libelle: 'Annulés' },
];

export default function Index({ colis, filtres, statuts, compteurs }) {
    const [valeurs, setValeurs] = useState({ ...VIDES, ...retenir(filtres) });

    const actif = filtres.onglet ?? null;
    const filtre = CHAMPS.some((champ) => filtres[champ]);
    const avances = ['du', 'au'].some((champ) => filtres[champ]);

    const modifier = (champ) => (e) => setValeurs({ ...valeurs, [champ]: e.target.value });

    const chercher = (e) => {
        e.preventDefault();
        const renseignes = Object.fromEntries(Object.entries(valeurs).filter(([, valeur]) => valeur !== ''));
        router.get(
            route('colis.index'),
            { ...renseignes, ...(actif ? { onglet: actif } : {}) },
            { preserveState: true, replace: true },
        );
    };

    const reinitialiser = () => {
        setValeurs({ ...VIDES });
        router.get(route('colis.index'), actif ? { onglet: actif } : {});
    };

    const classeOnglet = (onglet) => {
        if (actif === onglet.cle) {
            return ONGLET_ACTIF;
        }

        return onglet.alerte && compteurs[onglet.compteur] > 0 ? ONGLET_ALERTE : ONGLET_INACTIF;
    };

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Suivi des colis"
                    description="Recherche et historique, en lecture seule. Pour agir sur un colis (changer son statut, l'annuler, le supprimer), ouvrez sa commande : chaque colis y porte ses actions."
                />
            }
        >
            <Head title="Suivi des colis" />

            <div className="mb-4 flex flex-wrap gap-2">
                {ONGLETS.map((onglet) => (
                    <button
                        key={onglet.cle ?? 'tous'}
                        type="button"
                        onClick={() => router.get(route('colis.index'), onglet.cle ? { onglet: onglet.cle } : {})}
                        className={ONGLET + classeOnglet(onglet)}
                    >
                        {onglet.libelle}
                        <span
                            className={
                                'rounded-full px-2 text-xs font-semibold ' +
                                (actif === onglet.cle ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600')
                            }
                        >
                            {compteurs[onglet.compteur]}
                        </span>
                    </button>
                ))}
            </div>

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher}>
                    <div className="flex flex-wrap items-end gap-3">
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Référence</label>
                            <input value={valeurs.reference} onChange={modifier('reference')} className={CLASSE_CHAMP + ' w-40'} />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Client</label>
                            <input value={valeurs.client} onChange={modifier('client')} className={CLASSE_CHAMP + ' w-44'} />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Téléphone</label>
                            <input value={valeurs.telephone} onChange={modifier('telephone')} className={CLASSE_CHAMP + ' w-40'} />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Statut précis</label>
                            <select value={valeurs.statut} onChange={modifier('statut')} className={CLASSE_CHAMP}>
                                <option value="">Tous</option>
                                {Object.entries(statuts).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <Bouton type="submit">Filtrer</Bouton>
                        {filtre && (
                            <button type="button" onClick={reinitialiser} className="pb-2 text-sm text-slate-500 hover:text-slate-700 hover:underline">
                                Réinitialiser
                            </button>
                        )}
                    </div>

                    <details className="mt-3" open={avances}>
                        <summary className="cursor-pointer select-none text-sm font-medium text-blue-700 hover:underline">
                            Filtrer par dates
                        </summary>
                        <div className="mt-3 grid gap-3 sm:max-w-md sm:grid-cols-2">
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Du</label>
                                <ChampDate value={valeurs.du} onChange={modifier('du')} />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Au</label>
                                <ChampDate value={valeurs.au} onChange={modifier('au')} />
                            </div>
                        </div>
                    </details>
                </form>
            </Carte>

            {/* Grand écran : tableau */}
            <div className="hidden md:block">
                <Tableau
                    entetes={[
                        { libelle: 'Colis' },
                        { libelle: 'Commande' },
                        { libelle: 'Client' },
                        { libelle: 'Poids', droite: true },
                        { libelle: 'Date' },
                        { libelle: 'Statut' },
                    ]}
                    vide={colis.data.length === 0}
                    messageVide={filtre || actif ? 'Aucun colis ne correspond à votre recherche.' : 'Aucun colis.'}
                >
                    {colis.data.map((c) => (
                        <tr key={c.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <Link href={route('colis.show', c.id)} className="font-medium text-slate-900 hover:text-blue-700 hover:underline">
                                    {c.reference}
                                </Link>
                                <div className="text-xs text-slate-500">{c.description}</div>
                            </td>
                            <td className="px-5 py-4">
                                <Link href={route('commandes.show', c.commande_id)} className="font-medium text-blue-700 hover:underline">
                                    {c.commande_reference}
                                </Link>
                            </td>
                            <td className="px-5 py-4 text-slate-900">
                                {c.client}
                                <div className="text-xs text-slate-500">{c.telephone}</div>
                            </td>
                            <td className="px-5 py-4 text-right text-slate-600">{Number(c.poids)} kg</td>
                            <td className="px-5 py-4 text-slate-600">{c.date}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                            </td>
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {colis.data.map((c) => (
                    <Carte key={c.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <Link href={route('colis.show', c.id)} className="font-semibold text-slate-900 hover:underline">
                                    {c.reference}
                                </Link>
                                <p className="text-xs text-slate-500">{c.description}</p>
                            </div>
                            <StatutBadge valeur={c.statut} libelle={c.statut_libelle} />
                        </div>

                        <p className="mt-2 text-sm text-slate-900">
                            {c.client} <span className="text-slate-500">· {c.telephone}</span>
                        </p>

                        <div className="mt-2 flex items-center justify-between text-sm">
                            <Link href={route('commandes.show', c.commande_id)} className="font-medium text-blue-700 hover:underline">
                                {c.commande_reference}
                            </Link>
                            <span className="text-slate-500">
                                {Number(c.poids)} kg · {c.date}
                            </span>
                        </div>
                    </Carte>
                ))}

                {colis.data.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        {filtre || actif ? 'Aucun colis ne correspond à votre recherche.' : 'Aucun colis.'}
                    </Carte>
                )}
            </div>

            <Pagination links={colis.links} />
        </AuthenticatedLayout>
    );
}