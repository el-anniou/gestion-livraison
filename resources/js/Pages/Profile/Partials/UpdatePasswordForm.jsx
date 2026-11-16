import { Bouton, CLASSE_CHAMP, Champ } from '@/Components/Ui';
import { useForm } from '@inertiajs/react';
import { useRef } from 'react';

export default function UpdatePasswordForm({ className = '' }) {
    const motDePasse = useRef(null);
    const motDePasseActuel = useRef(null);

    const { data, setData, errors, put, reset, processing, recentlySuccessful } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const soumettre = (e) => {
        e.preventDefault();

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (erreurs) => {
                if (erreurs.password) {
                    reset('password', 'password_confirmation');
                    motDePasse.current?.focus();
                }

                if (erreurs.current_password) {
                    reset('current_password');
                    motDePasseActuel.current?.focus();
                }
            },
        });
    };

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-semibold text-slate-900">Mot de passe</h2>
                <p className="mt-1 text-sm text-slate-500">Utilisez un mot de passe long et difficile à deviner, pour protéger votre compte.</p>
            </header>

            <form onSubmit={soumettre} className="mt-6 space-y-5">
                <Champ id="current_password" libelle="Mot de passe actuel" erreur={errors.current_password}>
                    <input
                        id="current_password"
                        ref={motDePasseActuel}
                        type="password"
                        className={CLASSE_CHAMP}
                        value={data.current_password}
                        autoComplete="current-password"
                        onChange={(e) => setData('current_password', e.target.value)}
                    />
                </Champ>

                <Champ id="password" libelle="Nouveau mot de passe" erreur={errors.password}>
                    <input
                        id="password"
                        ref={motDePasse}
                        type="password"
                        className={CLASSE_CHAMP}
                        value={data.password}
                        autoComplete="new-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Champ>

                <Champ id="password_confirmation" libelle="Confirmation du nouveau mot de passe" erreur={errors.password_confirmation}>
                    <input
                        id="password_confirmation"
                        type="password"
                        className={CLASSE_CHAMP}
                        value={data.password_confirmation}
                        autoComplete="new-password"
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                </Champ>

                <div className="flex items-center gap-4">
                    <Bouton type="submit" disabled={processing}>
                        Changer le mot de passe
                    </Bouton>
                    {recentlySuccessful && <span className="text-sm font-medium text-green-700">Mot de passe modifié.</span>}
                </div>
            </form>
        </section>
    );
}