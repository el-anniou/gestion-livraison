import InputError from '@/Components/InputError';
import { CLASSE_CHAMP } from '@/Components/Ui';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const soumettre = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title="Mot de passe oublié" />

            <h1 className="text-xl font-semibold text-slate-900">Mot de passe oublié ?</h1>
            <p className="mt-1 text-sm text-slate-600">
                Indiquez votre adresse e-mail : nous vous envoyons un lien pour choisir un nouveau mot de passe.
            </p>

            {status && <div className="mt-4 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-800">{status}</div>}

            <form onSubmit={soumettre} className="mt-6 space-y-5">
                <div>
                    <label htmlFor="email" className="block text-sm font-medium text-slate-700">
                        Adresse e-mail
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className={CLASSE_CHAMP + ' mt-1.5'}
                        autoFocus
                        placeholder="vous@exemple.mg"
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-xl bg-gradient-to-r from-blue-800 to-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:from-blue-700 hover:to-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:opacity-60"
                >
                    {processing ? 'Envoi…' : 'Envoyer le lien'}
                </button>
            </form>

            <p className="mt-6 text-center text-sm text-slate-600">
                <Link href={route('login')} className="font-medium text-blue-700 hover:underline">
                    ← Retour à la connexion
                </Link>
            </p>
        </GuestLayout>
    );
}