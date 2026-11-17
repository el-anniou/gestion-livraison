import { delai } from '@/Components/Dash/outils';
import Marque, { IconeColis } from '@/Components/Marque';
import { ar } from '@/format';
import { Head, Link } from '@inertiajs/react';

const TRAIT = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round' };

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
    'inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-blue-900 shadow-lg transition hover:bg-blue-50';
const BOUTON_SECONDAIRE =
    'inline-flex items-center justify-center rounded-xl bg-white/10 px-6 py-3 text-sm font-semibold text-white ring-1 ring-inset ring-white/40 transition hover:bg-white/20';

export default function Accueil({ apercu }) {
    return (
        <>
            <Head title="Livraison à Antananarivo" />

            <div className="min-h-screen bg-white">
                {/* Haut de page */}
                <header className="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 text-white">
                    <div className="pointer-events-none absolute -right-20 -top-24 h-96 w-96 rounded-full bg-white/10" />
                    <div className="pointer-events-none absolute -bottom-32 left-1/4 h-96 w-96 rounded-full bg-white/5" />
                    <svg
                        className="pointer-events-none absolute bottom-0 left-0 h-28 w-full text-white/20"
                        viewBox="0 0 1200 120"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path d="M0 100 C 200 20, 380 130, 600 60 S 1000 10, 1200 80" stroke="currentColor" strokeWidth="2" strokeDasharray="4 10" strokeLinecap="round" />
                        <circle cx="600" cy="60" r="6" fill="currentColor" />
                        <circle cx="1130" cy="62" r="8" fill="currentColor" />
                    </svg>

                    <nav className="relative mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
                        <Marque clair />
                        <div className="flex items-center gap-2 sm:gap-3">
                            <Link href={route('login')} className="rounded-lg px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10">
                                Se connecter
                            </Link>
                            <Link
                                href={route('inscription')}
                                className="hidden rounded-lg bg-white px-4 py-2 text-sm font-semibold text-blue-900 shadow transition hover:bg-blue-50 sm:inline-flex"
                            >
                                Créer un compte
                            </Link>
                        </div>
                    </nav>

                    <div className="relative mx-auto max-w-6xl px-4 pb-24 pt-12 sm:px-6 sm:pb-32 sm:pt-20 lg:px-8">
                        <div className="max-w-3xl">
                            <p className="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-blue-100">
                                Agence de livraison · Antananarivo
                            </p>
                            <h1 className="mt-5 text-4xl font-semibold leading-tight sm:text-6xl">Vos colis, livrés partout dans la ville.</h1>
                            <p className="mt-5 max-w-2xl text-lg text-blue-100">
                                Commandez en quelques instants, suivez chaque colis étape par étape et payez à l'agence ou à la livraison.
                            </p>

                            <div className="mt-8 flex flex-wrap gap-3">
                                <Link href={route('inscription')} className={BOUTON_PRINCIPAL}>
                                    Créer un compte
                                </Link>
                                <Link href={route('login')} className={BOUTON_SECONDAIRE}>
                                    Se connecter
                                </Link>
                            </div>
                        </div>

                        <dl className="mt-12 grid max-w-3xl grid-cols-3 gap-3">
                            {[
                                [apercu.zones > 0 ? apercu.zones : '—', apercu.zones > 1 ? 'arrondissements desservis' : 'arrondissement desservi'],
                                [apercu.a_partir_de ? 'dès ' + ar(apercu.a_partir_de) : '—', 'pour un petit colis'],
                                [delai(apercu.delai_express_heures), 'en livraison express'],
                            ].map(([valeur, libelle]) => (
                                <div key={libelle} className="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur">
                                    <dt className="text-xl font-semibold sm:text-3xl">{valeur}</dt>
                                    <dd className="text-xs text-blue-100 sm:text-sm">{libelle}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </header>

                <main>
                    {/* Ce que propose l'application */}
                    <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                        <h2 className="text-2xl font-semibold text-slate-900 sm:text-3xl">Ce qu'on vous propose</h2>
                        <p className="mt-2 max-w-2xl text-slate-600">
                            Une agence de livraison qui prend en charge vos colis et les livre à l'adresse que vous indiquez.
                        </p>

                        <div className="mt-10 grid gap-6 md:grid-cols-3">
                            {[
                                {
                                    icone: <IconeSuivi />,
                                    titre: 'Un suivi à chaque étape',
                                    texte: "De la prise en charge à la livraison, vous voyez où en est chaque colis, depuis votre espace.",
                                },
                                {
                                    icone: <IconeTarif />,
                                    titre: 'Des tarifs clairs',
                                    texte: "Un tarif par arrondissement et par poids. Vous connaissez le prix avant de commander, sans surprise.",
                                },
                                {
                                    icone: <IconePaiement />,
                                    titre: 'Un paiement simple',
                                    texte: "Payez à l'agence ou à la livraison : espèces, mobile money ou carte. Un seul paiement par commande.",
                                },
                            ].map((offre) => (
                                <div key={offre.titre} className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                                    <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-800">{offre.icone}</span>
                                    <h3 className="mt-4 text-lg font-semibold text-slate-900">{offre.titre}</h3>
                                    <p className="mt-2 text-sm text-slate-600">{offre.texte}</p>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Comment ça marche */}
                    <section className="bg-slate-50">
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                            <h2 className="text-2xl font-semibold text-slate-900 sm:text-3xl">Simple comme trois étapes</h2>

                            <ol className="mt-10 grid gap-8 md:grid-cols-3">
                                {[
                                    ['Vous commandez', "Créez votre compte, choisissez l'arrondissement de livraison et indiquez l'adresse."],
                                    ["L'agence prend vos colis", 'Elle les enregistre, calcule le prix exact selon leur poids et confirme votre commande.'],
                                    ['Vos colis sont livrés', 'Un livreur les apporte à la porte. Vous suivez la livraison depuis votre espace.'],
                                ].map(([titre, texte], i) => (
                                    <li key={titre} className="flex gap-4">
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-800 text-base font-semibold text-white shadow">
                                            {i + 1}
                                        </span>
                                        <span>
                                            <span className="block font-semibold text-slate-900">{titre}</span>
                                            <span className="mt-1 block text-sm text-slate-600">{texte}</span>
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    {/* Appel final */}
                    <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                        <div className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-900 to-blue-700 px-6 py-12 text-center text-white shadow-lg">
                            <div className="pointer-events-none absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/10" />
                            <IconeColis className="relative mx-auto h-10 w-10 text-blue-200" />
                            <h2 className="relative mt-4 text-2xl font-semibold sm:text-3xl">Prêt à expédier ?</h2>
                            <p className="relative mx-auto mt-2 max-w-xl text-blue-100">
                                Créez votre compte client : vous pourrez passer votre première commande dans la minute.
                            </p>
                            <div className="relative mt-6 flex flex-wrap justify-center gap-3">
                                <Link href={route('inscription')} className={BOUTON_PRINCIPAL}>
                                    Créer un compte
                                </Link>
                                <Link href={route('login')} className={BOUTON_SECONDAIRE}>
                                    Se connecter
                                </Link>
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-200 bg-white">
                    <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-6 text-center text-sm text-slate-500 sm:flex-row sm:px-6 sm:text-left lg:px-8">
                        <Marque />
                        <p>Agents et livreurs : connectez-vous avec le compte fourni par l'agence.</p>
                    </div>
                </footer>
            </div>
        </>
    );
}