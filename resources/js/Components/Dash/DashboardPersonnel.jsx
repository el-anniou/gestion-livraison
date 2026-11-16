import { Carte } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function DashboardLivreur({ livreur }) {
    const user = usePage().props.auth.user;

    const resume = livreur ?? {};
    const enCours = !!resume.en_cours_id;
    const traites = (resume.total ?? 0) - (resume.restants ?? 0);

    const date = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });

    return (
        <AuthenticatedLayout>
            <Head title="Accueil" />

            <div className="mx-auto max-w-2xl space-y-5">
                {/* Bandeau */}
                <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 p-6 text-white shadow-lg">
                    <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10" />

                    <p className="relative text-sm capitalize text-blue-200">{date}</p>
                    <h1 className="relative mt-1 text-2xl font-semibold">Bonjour {user.prenom} !</h1>

                    <div className="relative mt-5 grid grid-cols-2 gap-3">
                        <div className="rounded-2xl bg-white/10 px-4 py-3">
                            <p className="text-2xl font-semibold">{resume.livres_aujourdhui ?? 0}</p>
                            <p className="text-xs text-blue-100">livrés aujourd'hui</p>
                        </div>
                        <div className="rounded-2xl bg-white/10 px-4 py-3">
                            <p className="text-2xl font-semibold">{resume.a_effectuer ?? 0}</p>
                            <p className="text-xs text-blue-100">tournée{(resume.a_effectuer ?? 0) > 1 ? 's' : ''} à effectuer</p>
                        </div>
                    </div>
                </div>

                {/* Tournée en cours */}
                {enCours ? (
                    <Carte className="overflow-hidden">
                        <div className="p-6">
                            <p className="text-sm font-medium text-green-700">Tournée en cours</p>
                            <p className="mt-1 text-xl font-semibold text-slate-900">{resume.en_cours}</p>

                            <div className="mt-4 flex items-end justify-between text-sm">
                                <span className="text-slate-600">
                                    <strong className="text-slate-900">{resume.restants}</strong> colis à traiter sur {resume.total}
                                </span>
                                <span className="text-slate-400">{traites} traités</span>
                            </div>
                            <div className="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    className="h-full rounded-full bg-green-500 transition-all"
                                    style={{ width: (resume.total ? (traites / resume.total) * 100 : 0) + '%' }}
                                />
                            </div>
                        </div>

                        <div className="border-t border-slate-100 p-3">
                            <Link
                                href={route('livreur.tournees.show', resume.en_cours_id)}
                                className="flex h-14 items-center justify-center rounded-xl bg-blue-800 text-base font-semibold text-white shadow hover:bg-blue-700"
                            >
                                Continuer la tournée
                            </Link>
                        </div>
                    </Carte>
                ) : resume.prochaine ? (
                    <Carte className="overflow-hidden">
                        <div className="p-6">
                            <p className="text-sm font-medium text-blue-700">Prochaine tournée</p>
                            <p className="mt-1 text-xl font-semibold text-slate-900">{resume.prochaine.reference}</p>
                            <p className="mt-1 text-sm text-slate-600">
                                {resume.prochaine.date} · {resume.prochaine.creneau}
                            </p>
                            <p className="mt-3 text-sm text-slate-700">
                                <strong>{resume.prochaine.colis_count}</strong> colis à livrer
                            </p>
                        </div>

                        <div className="border-t border-slate-100 p-3">
                            <Link
                                href={route('livreur.tournees.show', resume.prochaine.id)}
                                className="flex h-14 items-center justify-center rounded-xl bg-green-700 text-base font-semibold text-white shadow hover:bg-green-600"
                            >
                                Voir la tournée et démarrer
                            </Link>
                        </div>
                    </Carte>
                ) : (
                    <Carte className="p-10 text-center">
                        <p className="text-lg font-semibold text-slate-900">Rien à livrer pour le moment</p>
                        <p className="mt-1 text-sm text-slate-500">Vos prochaines tournées apparaîtront ici dès que l'agence vous les affecte.</p>
                    </Carte>
                )}

                <Link
                    href={route('livreur.tournees.index')}
                    className="flex h-12 items-center justify-center rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                >
                    Toutes mes tournées
                </Link>
            </div>
        </AuthenticatedLayout>
    );
}