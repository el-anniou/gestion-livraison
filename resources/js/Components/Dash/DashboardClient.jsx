import SimulateurPrix from '@/Components/Dash/SimulateurPrix';
import { coefficient, delai, kg, quartiers } from '@/Components/Dash/outils';
import StatutBadge from '@/Components/StatutBadge';
import SuiviCommande from '@/Components/SuiviCommande';
import { Carte } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

function Etape({ numero, titre, children }) {
    return (
        <li className="flex gap-4">
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-800 text-base font-semibold text-white shadow">
                {numero}
            </span>
            <span>
                <span className="block font-semibold text-slate-900">{titre}</span>
                <span className="mt-0.5 block text-sm text-slate-600">{children}</span>
            </span>
        </li>
    );
}

export default function DashboardClient({ grille, suivi }) {
    const user = usePage().props.auth.user;
    const zones = grille?.zones ?? [];
    const regles = grille?.regles;
    const tranches = grille?.tranches ?? [];

    const [zoneId, setZoneId] = useState(zones[0]?.id ?? null);

    const choisirZone = (id) => {
        setZoneId(id);
        document.getElementById('simulateur')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const prixMax = Math.max(1, ...tranches.map((t) => t.prix));
    const tarifsDifferents = new Set(zones.map((z) => z.tarif_base)).size > 1;

    return (
        <AuthenticatedLayout>
            <Head title="Accueil" />

            <div className="space-y-12">
                {/* Vitrine */}
                <section className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 px-6 py-10 text-white shadow-lg sm:px-10 sm:py-14">
                    <div className="pointer-events-none absolute -right-16 -top-16 h-72 w-72 rounded-full bg-white/10" />
                    <div className="pointer-events-none absolute -bottom-24 left-1/3 h-72 w-72 rounded-full bg-white/5" />
                    <svg
                        className="pointer-events-none absolute bottom-0 left-0 h-24 w-full text-white/20"
                        viewBox="0 0 1200 120"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path d="M0 100 C 200 20, 380 130, 600 60 S 1000 10, 1200 80" stroke="currentColor" strokeWidth="2" strokeDasharray="4 10" strokeLinecap="round" />
                        <circle cx="600" cy="60" r="6" fill="currentColor" />
                        <circle cx="1130" cy="62" r="8" fill="currentColor" />
                    </svg>

                    <div className="relative max-w-2xl">
                        <p className="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-blue-100">
                            Bonjour {user.prenom} · Livraison à Antananarivo
                        </p>
                        <h1 className="mt-4 text-3xl font-semibold leading-tight sm:text-5xl">Vos colis, livrés partout dans Antananarivo.</h1>
                        <p className="mt-4 text-base text-blue-100 sm:text-lg">
                            Des tarifs clairs par arrondissement, un suivi à chaque étape et un paiement à l'agence ou à la livraison.
                        </p>

                        <div className="mt-7 flex flex-wrap gap-3">
                            {suivi?.peut_commander && (
                                <Link
                                    href={route('commandes.create')}
                                    className="inline-flex items-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-blue-900 shadow transition hover:bg-blue-50"
                                >
                                    Passer une commande
                                </Link>
                            )}
                            <a
                                href="#tarifs"
                                className="inline-flex items-center rounded-xl bg-white/10 px-6 py-3 text-sm font-semibold text-white ring-1 ring-inset ring-white/40 transition hover:bg-white/20"
                            >
                                Voir les tarifs
                            </a>
                        </div>
                    </div>

                    {regles && (
                        <dl className="relative mt-10 grid max-w-3xl grid-cols-3 gap-3">
                            {[
                                [zones.length, zones.length > 1 ? 'arrondissements desservis' : 'arrondissement desservi'],
                                [grille.a_partir_de ? 'dès ' + ar(grille.a_partir_de) : '—', 'pour un petit colis'],
                                [delai(regles.delai_express_heures), 'en livraison express'],
                            ].map(([valeur, libelle]) => (
                                <div key={libelle} className="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur">
                                    <dt className="text-xl font-semibold sm:text-2xl">{valeur}</dt>
                                    <dd className="text-xs text-blue-100 sm:text-sm">{libelle}</dd>
                                </div>
                            ))}
                        </dl>
                    )}
                </section>

                {/* Mes commandes */}
                <section>
                    <Carte className="p-6 sm:p-8">
                        {suivi?.derniere ? (
                            <>
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-sm text-slate-500">Votre dernière commande</p>
                                        <p className="flex flex-wrap items-center gap-3 text-xl font-semibold text-slate-900">
                                            {suivi.derniere.reference}
                                            <StatutBadge valeur={suivi.derniere.statut} libelle={suivi.derniere.statut_libelle} />
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3 text-sm text-slate-600">
                                        <span className="rounded-full bg-blue-50 px-3 py-1 font-medium text-blue-800">
                                            {suivi.en_cours} en cours
                                        </span>
                                        <a href={suivi.derniere.lien} className="font-semibold text-blue-700 hover:underline">
                                            Suivre ma commande →
                                        </a>
                                    </div>
                                </div>

                                {suivi.derniere.statut !== 'ANNULEE' && (
                                    <div className="mt-6">
                                        <SuiviCommande statut={suivi.derniere.statut} />
                                    </div>
                                )}
                            </>
                        ) : (
                            <div className="text-center">
                                <p className="text-lg font-semibold text-slate-900">Vous n'avez pas encore passé de commande.</p>
                                <p className="mt-1 text-sm text-slate-600">Indiquez où livrer : l'agence s'occupe de la suite.</p>
                                {suivi?.peut_commander && (
                                    <Link
                                        href={route('commandes.create')}
                                        className="mt-4 inline-flex rounded-xl bg-blue-800 px-6 py-3 text-sm font-semibold text-white shadow transition hover:bg-blue-700"
                                    >
                                        Passer ma première commande
                                    </Link>
                                )}
                            </div>
                        )}
                    </Carte>
                </section>

                {/* Comment ça marche */}
                <section>
                    <h2 className="text-2xl font-semibold text-slate-900">Simple comme trois étapes</h2>
                    <ol className="mt-6 grid gap-6 md:grid-cols-3">
                        <Etape numero="1" titre="Vous commandez">
                            Choisissez votre arrondissement et indiquez l'adresse de livraison. Votre commande est enregistrée en quelques instants.
                        </Etape>
                        <Etape numero="2" titre="L'agence prend en charge vos colis">
                            Elle les enregistre, calcule le prix exact selon le poids et confirme votre commande.
                        </Etape>
                        <Etape numero="3" titre="Vos colis sont livrés">
                            Suivez chaque étape depuis votre espace. Payez à l'agence ou à la livraison.
                        </Etape>
                    </ol>
                </section>

                {/* Tarifs */}
                {grille && zones.length > 0 && (
                    <section id="tarifs" className="scroll-mt-24 space-y-8">
                        <div>
                            <h2 className="text-2xl font-semibold text-slate-900 sm:text-3xl">Des tarifs transparents, par arrondissement</h2>
                            <p className="mt-2 max-w-2xl text-slate-600">
                                Choisissez votre arrondissement et le poids de votre colis : le prix s'affiche tout de suite, sans surprise.
                            </p>
                        </div>

                        <SimulateurPrix zones={zones} regles={regles} zoneId={zoneId} onZone={setZoneId} peutCommander={suivi?.peut_commander} />

                        {/* Les arrondissements */}
                        <div>
                            <h3 className="mb-4 text-lg font-semibold text-slate-900">Les arrondissements desservis</h3>

                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {zones.map((zone, i) => (
                                    <button
                                        key={zone.id}
                                        type="button"
                                        onClick={() => choisirZone(zone.id)}
                                        className={
                                            'group flex flex-col rounded-2xl border-2 bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md ' +
                                            (zoneId === zone.id ? 'border-blue-700' : 'border-transparent ring-1 ring-slate-200')
                                        }
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="font-semibold text-slate-900">{zone.nom}</h4>
                                                {tarifsDifferents && i === 0 && (
                                                    <span className="mt-1 inline-block rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold text-green-800">
                                                        Le plus économique
                                                    </span>
                                                )}
                                            </div>
                                            <div className="text-right">
                                                <p className="text-xs text-slate-500">à partir de</p>
                                                <p className="text-xl font-semibold text-blue-800">{ar(zone.tarif_base)}</p>
                                            </div>
                                        </div>

                                        <div className="mt-4 flex flex-1 flex-wrap content-start gap-1.5">
                                            {quartiers(zone.description).map((quartier) => (
                                                <span key={quartier} className="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">
                                                    {quartier}
                                                </span>
                                            ))}
                                        </div>

                                        {zone.exemple_standard !== null && (
                                            <p className="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-600">
                                                Un colis de 2 kg : <strong className="text-slate-900">{ar(zone.exemple_standard)}</strong>
                                                {zone.exemple_express !== null && <> · express {ar(zone.exemple_express)}</>}
                                            </p>
                                        )}

                                        <span className="mt-3 text-sm font-medium text-blue-700 group-hover:underline">Simuler dans cette zone →</span>
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Prix selon le poids */}
                        <div className="grid gap-6 lg:grid-cols-2">
                            <Carte className="p-6">
                                <h3 className="text-lg font-semibold text-slate-900">Le prix de chaque colis, selon son poids</h3>

                                <ul className="mt-5 space-y-3">
                                    {tranches.map((t, i) => (
                                        <li key={i}>
                                            <div className="flex items-baseline justify-between text-sm">
                                                <span className="font-medium text-slate-700">
                                                    {kg(t.min)} – {kg(t.max)} kg
                                                </span>
                                                <span className="font-semibold text-slate-900">{ar(t.prix)}</span>
                                            </div>
                                            <div className="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                                <div className="h-full rounded-full bg-gradient-to-r from-blue-700 to-blue-500" style={{ width: (t.prix / prixMax) * 100 + '%' }} />
                                            </div>
                                        </li>
                                    ))}
                                </ul>

                                {regles.seuil_supplement !== null && (
                                    <p className="mt-5 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                                        Au-delà de {kg(regles.seuil_supplement)} kg : <strong className="text-slate-900">+ {ar(regles.supplement_par_kg)}</strong> par kilo entamé.
                                    </p>
                                )}
                                <p className="mt-3 text-xs text-slate-500">
                                    Le tarif de base de l'arrondissement est compté une seule fois par commande, quel que soit le nombre de colis.
                                </p>
                            </Carte>

                            <Carte className="p-6">
                                <h3 className="text-lg font-semibold text-slate-900">Choisissez votre rythme</h3>

                                <div className="mt-5 grid gap-3 sm:grid-cols-2">
                                    <div className="rounded-xl border border-slate-200 p-4">
                                        <p className="text-sm font-semibold text-slate-900">Standard</p>
                                        <p className="mt-1 text-2xl font-semibold text-blue-800">{delai(regles.delai_standard_heures)}</p>
                                        <p className="text-xs text-slate-500">le tarif de la grille</p>
                                    </div>
                                    <div className="rounded-xl border-2 border-blue-700 bg-blue-50 p-4">
                                        <p className="text-sm font-semibold text-slate-900">Express</p>
                                        <p className="mt-1 text-2xl font-semibold text-blue-800">{delai(regles.delai_express_heures)}</p>
                                        <p className="text-xs text-slate-600">{coefficient(regles.coef_express)} sur le prix</p>
                                    </div>
                                </div>

                                <p className="mt-4 text-sm text-slate-600">
                                    Une commande urgente est majorée de {coefficient(regles.coef_urgente)}. Si l'express et l'urgence se cumulent, seul le coefficient le plus élevé s'applique.
                                </p>
                                <p className="mt-2 text-xs text-slate-500">Délais de livraison, à compter de la prise en charge.</p>
                            </Carte>
                        </div>
                    </section>
                )}

                {/* Appel final */}
                {suivi?.peut_commander && (
                    <section className="rounded-3xl bg-gradient-to-r from-blue-900 to-blue-700 px-6 py-10 text-center text-white shadow-lg sm:py-12">
                        <h2 className="text-2xl font-semibold sm:text-3xl">Prêt à expédier ?</h2>
                        <p className="mx-auto mt-2 max-w-xl text-blue-100">Passez votre commande en quelques instants. L'agence prend le relais.</p>
                        <Link
                            href={route('commandes.create')}
                            className="mt-6 inline-flex rounded-xl bg-white px-7 py-3 text-sm font-semibold text-blue-900 shadow transition hover:bg-blue-50"
                        >
                            Passer une commande
                        </Link>
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}