import { CHAMP, ChampIcone, ChampMotDePasse, Enveloppe, Epingle, Telephone } from '@/Components/ChampsConnexion';
import FondNuit from '@/Components/FondNuit';
import InputError from '@/Components/InputError';
import Marque from '@/Components/Marque';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Inscription() {
    const { data, setData, post, processing, errors, reset } = useForm({
        prenom: '',
        nom: '',
        email: '',
        telephone: '',
        adresse: '',
        password: '',
        password_confirmation: '',
    });

    const soumettre = (e) => {
        e.preventDefault();

        post(route('inscription.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title="Créer un compte" />

            <FondNuit largeur="max-w-lg">
                <div className="mb-6 flex justify-center">
                    <Link href="/">
                        <Marque clair />
                    </Link>
                </div>

                <div className="rounded-3xl bg-white/95 p-8 shadow-2xl ring-1 ring-white/20 backdrop-blur">
                    <h1 className="text-2xl font-semibold text-slate-900">Créer un compte client</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Commandez vos livraisons et suivez vos colis étape par étape.
                    </p>

                    <form onSubmit={soumettre} className="mt-7 space-y-5">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label htmlFor="prenom" className="block text-sm font-medium text-slate-700">
                                    Prénom
                                </label>
                                <input
                                    id="prenom"
                                    name="prenom"
                                    value={data.prenom}
                                    className={CHAMP + ' mt-1.5 px-4'}
                                    autoComplete="given-name"
                                    autoFocus
                                    onChange={(e) => setData('prenom', e.target.value)}
                                />
                                <InputError message={errors.prenom} className="mt-2" />
                            </div>

                            <div>
                                <label htmlFor="nom" className="block text-sm font-medium text-slate-700">
                                    Nom
                                </label>
                                <input
                                    id="nom"
                                    name="nom"
                                    value={data.nom}
                                    className={CHAMP + ' mt-1.5 px-4'}
                                    autoComplete="family-name"
                                    onChange={(e) => setData('nom', e.target.value)}
                                />
                                <InputError message={errors.nom} className="mt-2" />
                            </div>
                        </div>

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
                                placeholder="vous@exemple.mg"
                                onChange={(e) => setData('email', e.target.value)}
                            />
                            <InputError message={errors.email} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="telephone" className="block text-sm font-medium text-slate-700">
                                Téléphone
                            </label>
                            <ChampIcone
                                icone={<Telephone />}
                                id="telephone"
                                name="telephone"
                                value={data.telephone}
                                autoComplete="tel"
                                placeholder="034 00 000 00"
                                onChange={(e) => setData('telephone', e.target.value)}
                            />
                            <InputError message={errors.telephone} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="adresse" className="block text-sm font-medium text-slate-700">
                                Adresse
                            </label>
                            <ChampIcone
                                icone={<Epingle />}
                                id="adresse"
                                name="adresse"
                                value={data.adresse}
                                autoComplete="street-address"
                                placeholder="Quartier, rue, repère"
                                onChange={(e) => setData('adresse', e.target.value)}
                            />
                            <InputError message={errors.adresse} className="mt-2" />
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label htmlFor="password" className="block text-sm font-medium text-slate-700">
                                    Mot de passe
                                </label>
                                <ChampMotDePasse
                                    id="password"
                                    value={data.password}
                                    autoComplete="new-password"
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                                <InputError message={errors.password} className="mt-2" />
                            </div>

                            <div>
                                <label htmlFor="password_confirmation" className="block text-sm font-medium text-slate-700">
                                    Confirmation
                                </label>
                                <ChampMotDePasse
                                    id="password_confirmation"
                                    value={data.password_confirmation}
                                    autoComplete="new-password"
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                />
                            </div>
                        </div>
                        <p className="-mt-2 text-xs text-slate-500">Au moins 8 caractères.</p>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-gradient-to-r from-blue-800 to-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/30 transition hover:from-blue-700 hover:to-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:opacity-60"
                        >
                            {processing ? 'Création du compte…' : 'Créer mon compte'}
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-slate-600">
                        Déjà un compte ?{' '}
                        <Link href={route('login')} className="font-semibold text-blue-700 hover:underline">
                            Se connecter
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