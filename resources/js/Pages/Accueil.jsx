
import { delai } from '@/Components/Dash/outils';
import Marque, { IconeColis } from '@/Components/Marque';
import { ar } from '@/format';
import { Head, Link } from '@inertiajs/react';

const TRAIT = {
    fill: 'none',
    stroke: 'currentColor',
    strokeWidth: 1.7,
    strokeLinecap: 'round',
    strokeLinejoin: 'round',
};

function IconeSuivi() {
    return (
        <svg viewBox="0 0 24 24" className="h-6 w-6" {...TRAIT}>
            <path d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
            <circle cx="12" cy="10.5" r="2.3" />
        </svg>
    );
}

function IconeTarif() {
    return (
        <svg viewBox="0 0 24 24" className="h-6 w-6" {...TRAIT}>
            <path d="M3 12.5V4h8.5l9 9a1.5 1.5 0 0 1 0 2.1l-6.4 6.4a1.5 1.5 0 0 1-2.1 0L3 12.5Z" />
            <circle cx="7.5" cy="8.5" r="1.2" />
        </svg>
    );
}

function IconePaiement() {
    return (
        <svg viewBox="0 0 24 24" className="h-6 w-6" {...TRAIT}>
            <rect x="2.5" y="5" width="19" height="14" rx="2" />
            <path d="M2.5 10h19M6 15h4" />
        </svg>
    );
}

const BOUTON_PRINCIPAL =
    'inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-blue-900 shadow-lg shadow-blue-950/10 transition duration-200 hover:-translate-y-0.5 hover:bg-blue-50 hover:shadow-xl';

export default function Accueil({ apercu }) {
    const statistiques = [
        {
            valeur: apercu.zones > 0 ? apercu.zones : '—',
            libelle: apercu.zones > 1
                ? 'Arrondissements desservis'
                : 'Arrondissement desservi',
        },
        {
            valeur: apercu.a_partir_de
                ? `Dès ${ar(apercu.a_partir_de)}`
                : '—',
            libelle: 'Tarif pour un colis standard',
        },
        {
            valeur: delai(apercu.delai_express_heures),
            libelle: 'Délai de livraison express',
        },
    ];

    const services = [
        {
            icone: <IconeSuivi />,
            titre: 'Suivi des colis',
            texte: 'Suivez chaque étape de votre livraison, de la prise en charge jusqu’à la réception de votre colis.',
        },
        {
            icone: <IconeTarif />,
            titre: 'Tarifs transparents',
            texte: 'Le prix est calculé selon le poids du colis et la zone de destination. Vous connaissez le tarif avant de commander.',
        },
        {
            icone: <IconePaiement />,
            titre: 'Paiement flexible',
            texte: 'Réglez votre commande à l’agence ou à la livraison, en espèces, par mobile money ou par carte.',
        },
    ];

    const etapes = [
        {
            numero: '01',
            titre: 'Passez votre commande',
            texte: 'Créez votre compte, renseignez la destination et indiquez les informations nécessaires à votre livraison.',
        },
        {
            numero: '02',
            titre: 'Prise en charge',
            texte: 'L’agence enregistre vos colis, vérifie leur poids, calcule le tarif et confirme votre commande.',
        },
        {
            numero: '03',
            titre: 'Recevez vos colis',
            texte: 'Le livreur achemine vos colis à l’adresse indiquée. Vous pouvez suivre leur progression depuis votre espace.',
        },
    ];

    return (
        <>
            <Head title="Livraison à Antananarivo" />

            <div className="min-h-screen overflow-hidden bg-white text-slate-800">

                {/* En-tête et présentation */}
                <header className="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 text-white">

                    {/* Décoration */}
                    <div className="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-blue-400/10 blur-2xl" />
                    <div className="pointer-events-none absolute -bottom-40 left-1/4 h-96 w-96 rounded-full bg-white/5 blur-2xl" />

                    <nav className="relative z-10 mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
                        <Marque clair />

                        <div className="flex items-center gap-3">
                            <Link
                                href={route('login')}
                                className="rounded-lg px-3 py-2 text-sm font-semibold text-blue-100 transition hover:bg-white/10 hover:text-white"
                            >
                                Se connecter
                            </Link>

                            <Link
                                href={route('inscription')}
                                className="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-blue-900 shadow-sm transition hover:bg-blue-50"
                            >
                                Créer un compte
                            </Link>
                        </div>
                    </nav>

                    <div className="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pb-24 pt-14 sm:px-6 sm:pb-32 sm:pt-20 lg:grid-cols-2 lg:px-8">

                        <div className="max-w-xl">
                            <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-blue-100 backdrop-blur">
                                <span className="h-2 w-2 rounded-full bg-emerald-400" />
                                SERVICE DE LIVRAISON · ANTANANARIVO
                            </span>

                            <h1 className="mt-7 text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                                Vos colis,
                                <span className="block text-blue-200">
                                    notre priorité.
                                </span>
                            </h1>

                            <p className="mt-6 max-w-lg text-base leading-8 text-blue-100 sm:text-lg">
                                Envoyez vos colis en toute simplicité.
                                Profitez d’un service de livraison pratique,
                                de tarifs transparents et d’un suivi à chaque étape.
                            </p>

                            <div className="mt-8">
                                <Link
                                    href={route('inscription')}
                                    className={BOUTON_PRINCIPAL}
                                >
                                    Commencer maintenant
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M5 12h14m-6-6 6 6-6 6"
                                        />
                                    </svg>
                                </Link>
                            </div>

                            <div className="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-blue-100">
                                <span className="flex items-center gap-2">
                                    <svg className="h-4 w-4 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <path d="m5 12 4 4L19 6" />
                                    </svg>
                                    Suivi des colis
                                </span>

                                <span className="flex items-center gap-2">
                                    <svg className="h-4 w-4 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <path d="m5 12 4 4L19 6" />
                                    </svg>
                                    Paiement flexible
                                </span>
                            </div>
                        </div>

                        {/* Illustration de livraison */}
                        <div className="relative mx-auto flex w-full max-w-md items-center justify-center lg:justify-end">
                            <div className="absolute h-72 w-72 rounded-full border border-white/10 sm:h-96 sm:w-96" />
                            <div className="absolute h-60 w-60 rounded-full border border-white/10 sm:h-80 sm:w-80" />

                            <div className="relative flex aspect-square w-full max-w-sm items-center justify-center rounded-[2.5rem] border border-white/15 bg-white/[0.07] shadow-2xl shadow-blue-950/30 backdrop-blur-sm">
                                <div className="absolute inset-5 rounded-[2rem] border border-dashed border-white/20" />

                                <div className="relative flex h-40 w-40 items-center justify-center rounded-[2rem] bg-white shadow-2xl shadow-blue-950/20 sm:h-48 sm:w-48">
                                    <IconeColis className="h-24 w-24 text-blue-800 sm:h-28 sm:w-28" />
                                </div>

                                <div className="absolute -left-3 top-12 rounded-xl border border-white/20 bg-white px-4 py-3 text-blue-950 shadow-xl sm:-left-8">
                                    <p className="text-xs font-medium text-slate-500">Votre colis</p>
                                    <p className="mt-0.5 text-sm font-bold">Entre de bonnes mains</p>
                                </div>

                                <div className="absolute -bottom-3 right-2 rounded-xl border border-white/20 bg-white px-4 py-3 text-blue-950 shadow-xl sm:-right-5">
                                    <div className="flex items-center gap-2">
                                        <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                                <path d="m5 12 4 4L19 6" />
                                            </svg>
                                        </span>
                                        <div>
                                            <p className="text-xs text-slate-500">Livraison</p>
                                            <p className="text-sm font-bold">En toute simplicité</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main>

                    {/* Chiffres clés */}
                    <section className="relative z-10 mx-auto -mt-12 max-w-6xl px-4 sm:px-6 lg:px-8">
                        <div className="grid overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xl shadow-slate-200/60 sm:grid-cols-3">
                            {statistiques.map((stat, index) => (
                                <div
                                    key={stat.libelle}
                                    className={`px-5 py-7 text-center sm:px-6 ${index !== 0 ? 'border-t border-slate-100 sm:border-l sm:border-t-0' : ''
                                        }`}
                                >
                                    <p className="text-2xl font-bold tracking-tight text-blue-900 sm:text-3xl">
                                        {stat.valeur}
                                    </p>
                                    <p className="mt-2 text-xs font-medium text-slate-500 sm:text-sm">
                                        {stat.libelle}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Présentation des services */}
                    <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">

                        <div className="max-w-2xl">
                            <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">
                                Nos engagements
                            </span>

                            <h2 className="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                                Une livraison pensée pour vous.
                            </h2>

                            <p className="mt-4 text-base leading-7 text-slate-500">
                                Tout ce dont vous avez besoin pour envoyer et
                                recevoir vos colis simplement, avec une meilleure
                                visibilité sur votre commande.
                            </p>
                        </div>

                        <div className="mt-10 grid gap-5 md:grid-cols-3">
                            {services.map((service, index) => (
                                <div
                                    key={service.titre}
                                    className="group rounded-2xl border border-slate-100 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-blue-100 hover:shadow-xl hover:shadow-blue-900/5"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-700 transition group-hover:bg-blue-800 group-hover:text-white">
                                            {service.icone}
                                        </span>

                                        <span className="text-sm font-bold text-slate-200">
                                            0{index + 1}
                                        </span>
                                    </div>

                                    <h3 className="mt-6 text-lg font-bold text-slate-900">
                                        {service.titre}
                                    </h3>

                                    <p className="mt-3 text-sm leading-7 text-slate-500">
                                        {service.texte}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Fonctionnement */}
                    <section id="fonctionnement" className="bg-slate-50 py-20">
                        <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

                            <div className="mx-auto max-w-2xl text-center">
                                <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">
                                    Notre fonctionnement
                                </span>

                                <h2 className="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                                    Trois étapes, une livraison simplifiée.
                                </h2>

                                <p className="mt-4 text-sm leading-7 text-slate-500 sm:text-base">
                                    De votre commande à la réception de vos colis,
                                    chaque étape est pensée pour faciliter votre expérience.
                                </p>
                            </div>

                            <div className="relative mt-14 grid gap-10 md:grid-cols-3">

                                <div className="absolute left-[16%] right-[16%] top-7 hidden h-px bg-blue-200 md:block" />

                                {etapes.map((etape) => (
                                    <div key={etape.numero} className="relative text-center">
                                        <div className="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border-4 border-slate-50 bg-blue-800 text-sm font-bold text-white shadow-lg shadow-blue-900/15">
                                            {etape.numero}
                                        </div>

                                        <h3 className="mt-6 text-lg font-bold text-slate-900">
                                            {etape.titre}
                                        </h3>

                                        <p className="mx-auto mt-3 max-w-sm text-sm leading-7 text-slate-500">
                                            {etape.texte}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Invitation finale */}
                    <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                        <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 px-6 py-12 text-center text-white shadow-xl sm:px-12 sm:py-16">

                            <div className="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-white/10" />
                            <div className="pointer-events-none absolute -bottom-32 -left-20 h-72 w-72 rounded-full bg-white/5" />

                            <div className="relative">
                                <IconeColis className="mx-auto h-12 w-12 text-blue-200" />

                                <h2 className="mt-5 text-2xl font-bold tracking-tight sm:text-3xl">
                                    Vos colis méritent un service de qualité.
                                </h2>

                                <p className="mx-auto mt-4 max-w-xl text-sm leading-7 text-blue-100 sm:text-base">
                                    Rejoignez notre service de livraison et
                                    profitez d’une expérience simple pour
                                    livré vos colis partout à Antananarivo.
                                </p>
                            </div>
                        </div>
                    </section>
                </main>

                {/* Pied de page */}
                <footer className="border-t border-slate-100 bg-white">
                    <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">

                        <div className="flex flex-col items-center justify-between gap-5 sm:flex-row">

                            <div className="flex flex-col items-center gap-2 sm:items-start">
                                <Marque />
                                <p className="text-xs text-slate-400">
                                    Votre service de livraison à Antananarivo.
                                </p>
                            </div>

                            <div className="text-center sm:text-right">
                                <p className="text-sm font-semibold text-slate-700">
                                    Espace professionnel
                                </p>
                                <p className="mt-1 text-xs text-slate-500">
                                    Agents et livreurs : utilisez le compte fourni par l’agence.
                                </p>
                            </div>
                        </div>

                        <div className="mt-7 border-t border-slate-100 pt-5 text-center text-xs text-slate-400">
                            © {new Date().getFullYear()} · Tous droits réservés.
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
