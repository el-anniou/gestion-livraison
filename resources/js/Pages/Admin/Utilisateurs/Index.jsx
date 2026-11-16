import BoutonSupprimer from '@/Components/BoutonSupprimer';
import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Avatar, Bouton, BoutonLien, CLASSE_CHAMP, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const VIDES = { q: '', role: '', statut: '' };

const PUCE_ROLE = {
    ADMINISTRATEUR: 'bg-blue-100 text-blue-800',
    AGENT: 'bg-slate-100 text-slate-700',
};

export default function Index({ utilisateurs, filtres, roles, statuts }) {
    const [valeurs, setValeurs] = useState({ ...VIDES, ...filtres });

    const modifier = (champ) => (e) => setValeurs({ ...valeurs, [champ]: e.target.value });

    const chercher = (e) => {
        e.preventDefault();
        const renseignes = Object.fromEntries(Object.entries(valeurs).filter(([, valeur]) => valeur !== ''));
        router.get(route('admin.utilisateurs.index'), renseignes, { preserveState: true, replace: true });
    };

    const reinitialiser = () => {
        setValeurs({ ...VIDES });
        router.get(route('admin.utilisateurs.index'));
    };

    const basculer = (utilisateur) => {
        const desactiver = utilisateur.droits.bascule === 'INACTIF';
        const question = desactiver
            ? 'Désactiver le compte de ' + utilisateur.prenom + ' ' + utilisateur.nom + ' ? Il sera déconnecté tout de suite.'
            : 'Réactiver le compte de ' + utilisateur.prenom + ' ' + utilisateur.nom + ' ?';

        if (window.confirm(question)) {
            router.post(
                route('admin.utilisateurs.statut', utilisateur.id),
                { statut: utilisateur.droits.bascule },
                { preserveScroll: true },
            );
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Utilisateurs"
                    description="Les comptes des agents et des administrateurs. Les comptes des clients et des livreurs se gèrent dans leurs propres menus."
                    actions={<BoutonLien href={route('admin.utilisateurs.create')}>Nouveau compte</BoutonLien>}
                />
            }
        >
            <Head title="Utilisateurs" />

            <Carte className="mb-4 p-4">
                <form onSubmit={chercher} className="flex flex-wrap items-end gap-3">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-500">Nom, e-mail ou téléphone</label>
                        <input value={valeurs.q} onChange={modifier('q')} className={CLASSE_CHAMP + ' w-64'} />
                    </div>
                    <div>
                        <label className="mb-1 block text-xs font-medium text-slate-500">Rôle</label>
                        <select value={valeurs.role} onChange={modifier('role')} className={CLASSE_CHAMP}>
                            <option value="">Tous</option>
                            {Object.entries(roles).map(([valeur, libelle]) => (
                                <option key={valeur} value={valeur}>
                                    {libelle}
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
                    <Bouton type="submit">Filtrer</Bouton>
                    <button type="button" onClick={reinitialiser} className="pb-2 text-sm text-slate-500 hover:text-slate-700 hover:underline">
                        Réinitialiser
                    </button>
                </form>
            </Carte>

            <Tableau
                entetes={[
                    { libelle: 'Utilisateur' },
                    { libelle: 'Téléphone' },
                    { libelle: 'Rôle' },
                    { libelle: 'Statut' },
                    { libelle: '' },
                ]}
                vide={utilisateurs.data.length === 0}
                messageVide="Aucun utilisateur."
            >
                {utilisateurs.data.map((u) => (
                    <tr key={u.id} className="hover:bg-slate-50/60">
                        <td className="px-5 py-4">
                            <div className="flex items-center gap-3">
                                <Avatar prenom={u.prenom} nom={u.nom} />
                                <div className="min-w-0">
                                    <div className="font-medium text-slate-900">
                                        {u.prenom} {u.nom}
                                        {u.est_moi && <span className="ml-2 text-xs font-normal text-slate-500">(vous)</span>}
                                    </div>
                                    <div className="truncate text-xs text-slate-500">{u.email}</div>
                                </div>
                            </div>
                        </td>
                        <td className="px-5 py-4 text-slate-600">{u.telephone ?? '—'}</td>
                        <td className="px-5 py-4">
                            <span className={'rounded-full px-2.5 py-0.5 text-xs font-medium ' + (PUCE_ROLE[u.role] ?? PUCE_ROLE.AGENT)}>
                                {u.role_libelle}
                            </span>
                        </td>
                        <td className="px-5 py-4">
                            <StatutBadge valeur={u.statut} />
                        </td>
                        <td className="px-5 py-4">
                            <div className="flex flex-wrap items-center justify-end gap-4">
                                <Link href={route('admin.utilisateurs.edit', u.id)} className="font-medium text-blue-700 hover:underline">
                                    Modifier
                                </Link>
                                {u.droits.statut ? (
                                    <button
                                        type="button"
                                        onClick={() => basculer(u)}
                                        className={
                                            'font-medium hover:underline ' +
                                            (u.droits.bascule === 'INACTIF' ? 'text-amber-700' : 'text-green-700')
                                        }
                                    >
                                        {u.droits.bascule === 'INACTIF' ? 'Désactiver' : 'Réactiver'}
                                    </button>
                                ) : (
                                    <span className="max-w-[14rem] text-right text-xs text-slate-400">{u.droits.raison_statut}</span>
                                )}
                                {u.droits.supprimer && (
                                    <BoutonSupprimer
                                        url={route('admin.utilisateurs.destroy', u.id)}
                                        confirmation={'Supprimer le compte de ' + u.prenom + ' ' + u.nom + ' ? Il sera anonymisé : ses actions passées resteront attribuées à « Compte supprimé ».'}
                                    />
                                )}
                            </div>
                        </td>
                    </tr>
                ))}
            </Tableau>

            <Pagination links={utilisateurs.links} />
        </AuthenticatedLayout>
    );
}