import ChampDate from '@/Components/ChampDate';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

// Les seuls champs de filtre de la liste : rien d'autre n'est jamais renvoyé au serveur
const CHAMPS = ['q', 'statut', 'du', 'au', 'montant_min', 'montant_max'];
const VIDES = Object.fromEntries(CHAMPS.map((champ) => [champ, '']));
const retenir = (filtres) => Object.fromEntries(CHAMPS.map((champ) => [champ, filtres[champ] ?? '']));

const ONGLET = 'rounded-full px-4 py-1.5 text-sm font-medium transition ';
const ONGLET_ACTIF = 'bg-blue-800 text-white shadow-sm';
const ONGLET_INACTIF = 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';

// Les onglets du personnel : chacun correspond à un compteur de l'accueil
const ONGLETS = [
    { cle: null, libelle: 'Toutes' },
    { cle: 'a_traiter', libelle: 'À traiter' },
    { cle: 'a_receptionner', libelle: 'À réceptionner' },
    { cle: 'impayees', libelle: 'Livrées non payées' },
];

export default function Index({ commandes, filtres, statuts, personnel, peut_creer, compteurs, a_affecter_total }) {
    const [valeurs, setValeurs] = useState({ ...VIDES, ...retenir(filtres) });

    const actif = ONGLETS.find((onglet) => onglet.cle && filtres[onglet.cle] && filtres[onglet.cle] !== '0')?.cle ?? null;
    const avances = ['du', 'au', 'montant_min', 'montant_max'].some((champ) => filtres[champ]);
    const filtree = CHAMPS.some((champ) => filtres[champ]);

    const modifier = (champ) => (e) => setValeurs({ ...valeurs, [champ]: e.target.value });

    const renseignes = (source) => Object.fromEntries(Object.entries(source).filter(([, valeur]) => valeur !== ''));

    const chercher = (e) => {
        e.preventDefault();
        router.get(
            route('commandes.index'),
            { ...renseignes(valeurs), ...(actif ? { [actif]: 1 } : {}) },
            { preserveState: true, replace: true },
        );
    };

    const reinitialiser = () => {
        setValeurs({ ...VIDES });
        router.get(route('commandes.index'), actif ? { [actif]: 1 } : {});
    };

    const confirmer = (commande) => {
        router.post(route('commandes.confirmer', commande.id), {}, { preserveScroll: true });
    };

    /** Actions rapides du personnel : confirmer en un clic, ou compléter une commande sans colis. */
    const actions = (commande) => (
        <>
            {commande.peut_confirmer && (
                <button
                    type="button"
                    onClick={() => confirmer(commande)}
                    className="rounded-lg bg-green-700 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-green-600"
                >
                    Confirmer
                </button>
            )}
            {commande.a_completer && (
                <Link href={route('commandes.show', commande.id)} className="text-sm font-medium text-blue-700 hover:underline">
                    Ajouter les colis
                </Link>
            )}
        </>
    );

    const entetes = [
        { libelle: 'Commande' },
        ...(personnel ? [{ libelle: 'Client' }] : []),
        { libelle: 'Zone' },
        { libelle: 'Colis', droite: true },
        { libelle: 'Montant', droite: true },
        { libelle: 'Statut' },
        { libelle: 'Règlement' },
        ...(personnel ? [{ libelle: '' }] : []),
    ];

    const description = personnel
        ? 'Toutes les commandes : enregistrez, confirmez, affectez et suivez-les.'
        : 'Suivez l\'avancement de vos livraisons.';

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={personnel ? 'Commandes' : 'Mes commandes'}
                    description={description}
                    actions={
                        <>
                            {personnel && (
                                <BoutonLien href={route('gestion.affectation.index')} variante="secondaire">
                                    Commandes à affecter ({a_affecter_total})
                                </BoutonLien>
                            )}
                            {peut_creer && <BoutonLien href={route('commandes.create')}>Nouvelle commande</BoutonLien>}
                        </>
                    }
                />
            }
        >
            <Head title="Commandes" />

            {personnel && (
                <div className="mb-4 flex flex-wrap gap-2">
                    {ONGLETS.map((onglet) => (
                        <button
                            key={onglet.cle ?? 'toutes'}
                            type="button"
                            onClick={() => router.get(route('commandes.index'), onglet.cle ? { [onglet.cle]: 1 } : {})}
                            className={ONGLET + (actif === onglet.cle ? ONGLET_ACTIF : ONGLET_INACTIF)}
                        >
                            {onglet.libelle}
                            {onglet.cle ? ` (${compteurs[onglet.cle]})` : ''}
                        </button>
                    ))}
                </div>
            )}

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher}>
                    <div className="flex flex-wrap items-end gap-3">
                        <div className="min-w-[12rem] flex-1">
                            <label className="mb-1 block text-xs font-medium text-slate-500">
                                {personnel ? 'Référence, client ou téléphone' : 'Référence'}
                            </label>
                            <input value={valeurs.q} onChange={modifier('q')} className={CLASSE_CHAMP} placeholder="Rechercher" />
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
                        <Bouton type="submit">Filtrer</Bouton>
                        {filtree && (
                            <button type="button" onClick={reinitialiser} className="pb-2 text-sm text-slate-500 hover:text-slate-700 hover:underline">
                                Réinitialiser
                            </button>
                        )}
                    </div>

                    <details className="group mt-3" open={avances}>
                        <summary className="cursor-pointer select-none text-sm font-medium text-blue-700 hover:underline">
                            Plus de filtres (dates, montants)
                        </summary>
                        <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Du</label>
                                <ChampDate value={valeurs.du} onChange={modifier('du')} />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Au</label>
                                <ChampDate value={valeurs.au} onChange={modifier('au')} />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Montant min. (Ar)</label>
                                <input type="number" min="0" value={valeurs.montant_min} onChange={modifier('montant_min')} className={CLASSE_CHAMP} />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-medium text-slate-500">Montant max. (Ar)</label>
                                <input type="number" min="0" value={valeurs.montant_max} onChange={modifier('montant_max')} className={CLASSE_CHAMP} />
                            </div>
                        </div>
                    </details>
                </form>
            </Carte>

            {/* Grand écran : tableau */}
            <div className="hidden md:block">
                <Tableau entetes={entetes} vide={commandes.data.length === 0} messageVide="Aucune commande.">
                    {commandes.data.map((commande) => (
                        <tr key={commande.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <Link href={route('commandes.show', commande.id)} className="font-medium text-blue-700 hover:underline">
                                    {commande.reference}
                                </Link>
                                <div className="text-xs text-slate-500">{commande.date}</div>
                            </td>
                            {personnel && (
                                <td className="px-5 py-4 text-slate-900">
                                    {commande.client}
                                    <div className="text-xs text-slate-500">{commande.telephone}</div>
                                </td>
                            )}
                            <td className="px-5 py-4 text-slate-600">{commande.zone}</td>
                            <td className="px-5 py-4 text-right text-slate-600">{commande.colis_count}</td>
                            <td className="px-5 py-4 text-right font-medium text-slate-900">{ar(commande.montant)}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={commande.statut} libelle={commande.statut_libelle} />
                            </td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={commande.reglement.valeur} libelle={commande.reglement.libelle} />
                            </td>
                            {personnel && <td className="px-5 py-4 text-right">{actions(commande)}</td>}
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {commandes.data.map((commande) => (
                    <Carte key={commande.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <Link href={route('commandes.show', commande.id)} className="font-semibold text-blue-700 hover:underline">
                                    {commande.reference}
                                </Link>
                                <p className="text-xs text-slate-500">{commande.date}</p>
                            </div>
                            <StatutBadge valeur={commande.statut} libelle={commande.statut_libelle} />
                        </div>

                        {personnel && (
                            <p className="mt-2 text-sm text-slate-900">
                                {commande.client} <span className="text-slate-500">· {commande.telephone}</span>
                            </p>
                        )}

                        <div className="mt-3 flex items-center justify-between text-sm">
                            <span className="text-slate-600">
                                {commande.zone} · {commande.colis_count} colis
                            </span>
                            <span className="font-semibold text-slate-900">{ar(commande.montant)}</span>
                        </div>

                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <StatutBadge valeur={commande.reglement.valeur} libelle={commande.reglement.libelle} />
                            {personnel && <div className="flex items-center gap-3">{actions(commande)}</div>}
                        </div>
                    </Carte>
                ))}

                {commandes.data.length === 0 && (
                    <Carte className="p-8 text-center text-slate-500">
                        {filtree ? 'Aucune commande ne correspond à votre recherche.' : 'Aucune commande.'}
                    </Carte>
                )}
            </div>

            {!personnel && peut_creer && commandes.data.length === 0 && !filtree && (
                <div className="mt-6 rounded-2xl border border-blue-100 bg-blue-50 p-6 text-center">
                    <p className="font-medium text-blue-900">Vous n'avez pas encore passé de commande.</p>
                    <p className="mt-1 text-sm text-blue-800">Indiquez où livrer : l'agence s'occupe de la suite.</p>
                    <div className="mt-4 flex justify-center">
                        <BoutonLien href={route('commandes.create')}>Passer ma première commande</BoutonLien>
                    </div>
                </div>
            )}

            <Pagination links={commandes.links} />
        </AuthenticatedLayout>
    );
}