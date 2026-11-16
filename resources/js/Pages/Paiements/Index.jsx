import ActionsPaiement from '@/Components/ActionsPaiement';
import ChampDate from '@/Components/ChampDate';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Bouton, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const CHAMPS = ['statut', 'mode', 'livreur', 'du', 'au'];
const VIDES = Object.fromEntries(CHAMPS.map((champ) => [champ, '']));
const retenir = (filtres) => Object.fromEntries(CHAMPS.map((champ) => [champ, filtres[champ] ?? '']));

export default function Index({ paiements, total, filtres, statuts, modes, livreurs, personnel }) {
    const { errors } = usePage().props;
    const messages = Object.values(errors).filter((message) => typeof message === 'string');

    const [valeurs, setValeurs] = useState({ ...VIDES, ...retenir(filtres) });

    const filtree = CHAMPS.some((champ) => filtres[champ]);

    const modifier = (champ) => (e) => setValeurs({ ...valeurs, [champ]: e.target.value });

    const chercher = (e) => {
        e.preventDefault();
        const renseignes = Object.fromEntries(Object.entries(valeurs).filter(([, valeur]) => valeur !== ''));
        router.get(route('paiements.index'), renseignes, { preserveState: true, replace: true });
    };

    const reinitialiser = () => {
        setValeurs({ ...VIDES });
        router.get(route('paiements.index'));
    };

    const entetes = [
        { libelle: 'Paiement' },
        { libelle: 'Commande' },
        ...(personnel ? [{ libelle: 'Client' }] : []),
        { libelle: 'Montant', droite: true },
        { libelle: 'Mode' },
        { libelle: 'Statut' },
        ...(personnel ? [{ libelle: '' }] : []),
    ];

    const annulation = (p) =>
        p.annulation && (
            <div className="mt-1 text-xs text-slate-500">
                Annulé par {p.annulation.par} le {p.annulation.le} : {p.annulation.motif}
            </div>
        );

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={personnel ? 'Paiements' : 'Mes paiements'}
                    description={
                        personnel
                            ? 'Paiements enregistrés : validez les paiements annoncés, annulez ceux saisis par erreur.'
                            : 'Les paiements de vos commandes.'
                    }
                />
            }
        >
            <Head title="Paiements" />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            <Carte className="mb-5 flex flex-wrap items-center gap-4 p-5">
                <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-800">
                    <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.7" viewBox="0 0 24 24">
                        <rect x="2.5" y="5" width="19" height="14" rx="2" />
                        <path strokeLinecap="round" d="M2.5 10h19M6 15h4" />
                    </svg>
                </span>
                <div>
                    <p className="text-sm text-slate-500">{personnel ? 'Total encaissé sur la sélection (paiements valides)' : 'Total payé (paiements valides)'}</p>
                    <p className="text-2xl font-semibold text-slate-900">{ar(total)}</p>
                </div>
            </Carte>

            <Carte className="mb-5 p-4">
                <form onSubmit={chercher} className="flex flex-wrap items-end gap-3">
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
                        <label className="mb-1 block text-xs font-medium text-slate-500">Mode</label>
                        <select value={valeurs.mode} onChange={modifier('mode')} className={CLASSE_CHAMP}>
                            <option value="">Tous</option>
                            {Object.entries(modes).map(([valeur, libelle]) => (
                                <option key={valeur} value={valeur}>
                                    {libelle}
                                </option>
                            ))}
                        </select>
                    </div>
                    {personnel && (
                        <div>
                            <label className="mb-1 block text-xs font-medium text-slate-500">Saisi par le livreur</label>
                            <select value={valeurs.livreur} onChange={modifier('livreur')} className={CLASSE_CHAMP}>
                                <option value="">Tous</option>
                                {livreurs.map((livreur) => (
                                    <option key={livreur.id} value={livreur.id}>
                                        {livreur.libelle}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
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
                </form>
            </Carte>

            {/* Grand écran : tableau */}
            <div className="hidden md:block">
                <Tableau entetes={entetes} vide={paiements.data.length === 0} messageVide="Aucun paiement.">
                    {paiements.data.map((p) => (
                        <tr key={p.id} className="hover:bg-slate-50/60">
                            <td className="px-5 py-4">
                                <div className="font-medium text-slate-900">{p.reference}</div>
                                <div className="text-xs text-slate-500">
                                    {p.date}
                                    {personnel && ` · par ${p.saisi_par}`}
                                </div>
                            </td>
                            <td className="px-5 py-4">
                                <Link href={route('commandes.show', p.commande_id)} className="font-medium text-blue-700 hover:underline">
                                    {p.commande_reference}
                                </Link>
                            </td>
                            {personnel && <td className="px-5 py-4 text-slate-900">{p.client}</td>}
                            <td className="px-5 py-4 text-right font-medium text-slate-900">{ar(p.montant)}</td>
                            <td className="px-5 py-4 text-slate-600">{p.mode}</td>
                            <td className="px-5 py-4">
                                <StatutBadge valeur={p.statut} libelle={p.statut_libelle} />
                                {annulation(p)}
                            </td>
                            {personnel && (
                                <td className="px-5 py-4">
                                    <ActionsPaiement paiement={p} />
                                </td>
                            )}
                        </tr>
                    ))}
                </Tableau>
            </div>

            {/* Téléphone : cartes */}
            <div className="space-y-3 md:hidden">
                {paiements.data.map((p) => (
                    <Carte key={p.id} className="p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="font-semibold text-slate-900">{p.reference}</p>
                                <p className="text-xs text-slate-500">{p.date}</p>
                            </div>
                            <p className="font-semibold text-slate-900">{ar(p.montant)}</p>
                        </div>

                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <Link href={route('commandes.show', p.commande_id)} className="font-medium text-blue-700 hover:underline">
                                {p.commande_reference}
                            </Link>
                            <span className="text-slate-600">{p.mode}</span>
                        </div>

                        {personnel && <p className="mt-1 text-sm text-slate-600">{p.client}</p>}

                        <div className="mt-3">
                            <StatutBadge valeur={p.statut} libelle={p.statut_libelle} />
                            {annulation(p)}
                        </div>

                        {personnel && (
                            <div className="mt-3">
                                <ActionsPaiement paiement={p} />
                            </div>
                        )}
                    </Carte>
                ))}

                {paiements.data.length === 0 && <Carte className="p-8 text-center text-slate-500">Aucun paiement.</Carte>}
            </div>

            <Pagination links={paiements.links} />
        </AuthenticatedLayout>
    );
}