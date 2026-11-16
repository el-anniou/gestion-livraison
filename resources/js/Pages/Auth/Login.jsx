import InputError from '@/Components/InputError';
import Marque from '@/Components/Marque';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const TRAIT = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.7, strokeLinecap: 'round', strokeLinejoin: 'round' };

function Enveloppe() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3 7 9 6 9-6" />
        </svg>
    );
}

function Cadenas() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <rect x="5" y="11" width="14" height="9" rx="2" />
            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
        </svg>
    );
}

/** Œil ouvert (mot de passe masqué : cliquer pour l'afficher) ou œil barré (mot de passe affiché). */
function Oeil({ barre }) {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            {barre && <path d="M4 4l16 16" />}
        </svg>
    );
}

const CHAMP =
    'block w-full rounded-xl border-slate-300 bg-white py-3 pl-11 text-slate-900 shadow-sm placeholder:text-slate-400 ' +
    'focus:border-blue-600 focus:ring-blue-600';

const FOND = {
    backgroundImage:
        'radial-gradient(50rem 28rem at 8% 0%, rgba(37,99,235,.40), transparent 70%),' +
        'radial-gradient(44rem 26rem at 100% 100%, rgba(14,165,233,.28), transparent 70%),' +
        'linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),' +
        'linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px)',
    backgroundSize: 'auto, auto, 48px 48px, 48px 48px',
};

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const [visible, setVisible] = useState(false);

    const soumettre = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title="Connexion" />

            <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-950 px-4 py-10" style={FOND}>
                {/* Trajet de livraison décoratif */}
                <svg
                    className="pointer-events-none absolute bottom-0 left-0 w-full text-blue-400/30"
                    viewBox="0 0 1200 220"
                    fill="none"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M0 190 C 180 60, 320 220, 520 120 S 860 40, 1200 150"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeDasharray="4 10"
                        strokeLinecap="round"
                    />
                    <circle cx="520" cy="120" r="7" fill="currentColor" />
                    <circle cx="1120" cy="132" r="9" fill="currentColor" />
                </svg>

                <div className="relative w-full max-w-md">
                    <div className="mb-6 flex justify-center">
                        <Marque clair />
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
                                <div className="relative mt-1.5">
                                    <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <Enveloppe />
                                    </span>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        value={data.email}
                                        className={CHAMP + ' pr-4'}
                                        autoComplete="username"
                                        autoFocus
                                        placeholder="vous@exemple.mg"
                                        onChange={(e) => setData('email', e.target.value)}
                                    />
                                </div>
                                <InputError message={errors.email} className="mt-2" />
                            </div>

                            <div>
                                <label htmlFor="password" className="block text-sm font-medium text-slate-700">
                                    Mot de passe
                                </label>
                                <div className="relative mt-1.5">
                                    <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                        <Cadenas />
                                    </span>
                                    <input
                                        id="password"
                                        type={visible ? 'text' : 'password'}
                                        name="password"
                                        value={data.password}
                                        className={CHAMP + ' pr-12'}
                                        autoComplete="current-password"
                                        placeholder="••••••••"
                                        onChange={(e) => setData('password', e.target.value)}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setVisible((v) => !v)}
                                        aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                                        aria-pressed={visible}
                                        className="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3.5 text-slate-400 transition hover:text-blue-700 focus:outline-none focus-visible:text-blue-700"
                                    >
                                        <Oeil barre={visible} />
                                    </button>
                                </div>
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
                                    <Link
                                        href={route('password.request')}
                                        className="text-sm font-medium text-blue-700 hover:text-blue-600 hover:underline"
                                    >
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
                    </div>

                    <ul className="mt-6 flex flex-wrap justify-center gap-x-5 gap-y-1 text-xs text-blue-200/80">
                        <li>Suivi des colis</li>
                        <li>Tournées</li>
                        <li>Paiements</li>
                    </ul>

                    <p className="mt-4 text-center text-xs text-blue-200/70">
                        L'inscription n'est pas ouverte : votre compte est créé par l'agence.
                    </p>
                </div>
            </div>
        </>
    );
}