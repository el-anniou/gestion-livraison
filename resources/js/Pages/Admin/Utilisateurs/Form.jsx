import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, usePage } from '@inertiajs/react';

export default function Form({ utilisateur, roles }) {
    const modification = !!utilisateur;
    const { errors: erreursPage } = usePage().props;

    const { data, setData, post, put, processing, errors } = useForm({
        nom: utilisateur?.nom ?? '',
        prenom: utilisateur?.prenom ?? '',
        email: utilisateur?.email ?? '',
        telephone: utilisateur?.telephone ?? '',
        role: utilisateur?.role ?? 'AGENT',
        password: '',
        password_confirmation: '',
    });

    const soumettre = (e) => {
        e.preventDefault();

        if (modification) {
            put(route('admin.utilisateurs.update', utilisateur.id));
        } else {
            post(route('admin.utilisateurs.store'));
        }
    };

    const titre = modification ? 'Modifier ' + utilisateur.prenom + ' ' + utilisateur.nom : 'Nouveau compte';

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={titre}
                    description="Compte d'un agent ou d'un administrateur. L'adresse e-mail sert d'identifiant de connexion."
                />
            }
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                {erreursPage.role && !errors.role && (
                    <div className="rounded-xl bg-red-50 p-3 text-sm text-red-800">{erreursPage.role}</div>
                )}

                <Carte className="space-y-6 p-6">
                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="prenom" libelle="Prénom" erreur={errors.prenom}>
                            <input
                                id="prenom"
                                className={CLASSE_CHAMP}
                                value={data.prenom}
                                onChange={(e) => setData('prenom', e.target.value)}
                                autoFocus
                            />
                        </Champ>
                        <Champ id="nom" libelle="Nom" erreur={errors.nom}>
                            <input id="nom" className={CLASSE_CHAMP} value={data.nom} onChange={(e) => setData('nom', e.target.value)} />
                        </Champ>
                    </div>

                    <Champ id="email" libelle="Adresse e-mail" erreur={errors.email}>
                        <input
                            id="email"
                            type="email"
                            className={CLASSE_CHAMP}
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                        />
                    </Champ>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="telephone" libelle="Téléphone (facultatif)" erreur={errors.telephone}>
                            <input
                                id="telephone"
                                className={CLASSE_CHAMP}
                                value={data.telephone ?? ''}
                                onChange={(e) => setData('telephone', e.target.value)}
                            />
                        </Champ>

                        <Champ
                            id="role"
                            libelle="Rôle"
                            aide={utilisateur?.est_moi ? 'Vous ne pouvez pas modifier votre propre rôle.' : null}
                            erreur={errors.role}
                        >
                            <select
                                id="role"
                                className={CLASSE_CHAMP}
                                value={data.role}
                                onChange={(e) => setData('role', e.target.value)}
                                disabled={utilisateur?.est_moi}
                            >
                                {Object.entries(roles).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </Champ>
                    </div>
                </Carte>

                <Carte className="space-y-6 p-6">
                    <div>
                        <h3 className="font-semibold text-slate-900">{modification ? 'Nouveau mot de passe' : 'Mot de passe initial'}</h3>
                        {modification && <p className="mt-1 text-sm text-slate-500">Laissez vide pour conserver le mot de passe actuel.</p>}
                    </div>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="password" libelle="Mot de passe" erreur={errors.password}>
                            <input
                                id="password"
                                type="password"
                                autoComplete="new-password"
                                className={CLASSE_CHAMP}
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                            />
                        </Champ>
                        <Champ id="password_confirmation" libelle="Confirmation">
                            <input
                                id="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                className={CLASSE_CHAMP}
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                            />
                        </Champ>
                    </div>
                </Carte>

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        Enregistrer
                    </Bouton>
                    <BoutonLien href={route('admin.utilisateurs.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}