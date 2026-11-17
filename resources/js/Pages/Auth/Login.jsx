import { CHAMP, ChampIcone, ChampMotDePasse, Enveloppe } from '@/Components/ChampsConnexion';
import FondNuit from '@/Components/FondNuit';
import InputError from '@/Components/InputError';
import Marque from '@/Components/Marque';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const soumettre = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title="Connexion" />

            <FondNuit>
                <div className="mb-6 flex justify-center">
                    <Link href="/">
                        <Marque clair />
                    </Link>
                </div>

                <div className="rounded-3xl bg-white/95 p-8 shadow-2xl ring-1 ring-white/20 backdrop-blur">
                    <h1 className="text-2xl font-semibold text-slate-900">Bon retour</h1>
                    <p className="mt-1 text-sm text-slate-600">Connectez-vous pour accéder à votre espace.</p>

                    {status && <div className="mt-5 rounded-xl bg-green-50 p-3 text-sm font-medium text-green-800">{status}</div>}

                    <form onSubmit={soumettre} className="mt-7 space-y-5">
                        <div>
                            <label htmlFor="email" className="block text-sm font-medium text-slate-700">
                                Adresse e-mail
                            </label>
                            <ChampIcone
                                icone={<Enveloppe />}
                                id="email"
                                type="email"
                                name="email"
                                value={data.email}
                                autoComplete="username"
                                autoFocus
                                placeholder="vous@exemple.mg"
                                onChange={(e) => setData('email', e.target.value)}
                            />
                            <InputError message={errors.email} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="password" className="block text-sm font-medium text-slate-700">
                                Mot de passe
                            </label>
                            <ChampMotDePasse
                                id="password"
                                value={data.password}
                                autoComplete="current-password"
                                onChange={(e) => setData('password', e.target.value)}
                            />
                            <InputError message={errors.password} className="mt-2" />
                        </div>

                        <div className="flex items-center justify-between">
                            <label className="flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="rounded border-slate-300 text-blue-700 shadow-sm focus:ring-blue-600"
                                />
                                Se souvenir de moi
                            </label>

                            {canResetPassword && (
                                <Link href={route('password.request')} className="text-sm font-medium text-blue-700 hover:text-blue-600 hover:underline">
                                    Mot de passe oublié ?
                                </Link>
                            )}
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-gradient-to-r from-blue-800 to-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/30 transition hover:from-blue-700 hover:to-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:opacity-60"
                        >
                            {processing ? 'Connexion…' : 'Se connecter'}
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-slate-600">
                        Pas encore de compte ?{' '}
                        <Link href={route('inscription')} className="font-semibold text-blue-700 hover:underline">
                            Créer un compte
                        </Link>
                    </p>
                </div>

                <p className="mt-6 text-center text-xs text-blue-200/80">
                    <Link href="/" className="hover:underline">
                        ← Retour à l'accueil
                    </Link>
                </p>
            </FondNuit>
        </>
    );
}