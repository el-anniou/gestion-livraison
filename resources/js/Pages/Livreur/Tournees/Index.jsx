import Pagination from '@/Components/Pagination';
import StatutBadge from '@/Components/StatutBadge';
import { Carte, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

/** « 16/11/2026 » devient « Aujourd'hui », « Demain », « Hier » ou « lun. 16 nov. » ; `ecart` : jours avant (positif) ou après (négatif). */
function jour(date) {
    const [j, m, a] = date.split('/').map(Number);
    const tournee = new Date(a, m - 1, j);
    const aujourdhui = new Date();
    aujourdhui.setHours(0, 0, 0, 0);

    const ecart = Math.round((tournee - aujourdhui) / 86400000);

    const libelle =
        ecart === 0
            ? "Aujourd'hui"
            : ecart === 1
              ? 'Demain'
              : ecart === -1
                ? 'Hier'
                : tournee.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });

    return { libelle, ecart };
}

export default function Index({ tournees }) {
    const { errors } = usePage().props;
    const messages = Object.values(errors).filter((message) => typeof message === 'string');

    const demarrer = (tournee) => {
        const question = 'Démarrer la tournée ' + tournee.reference + ' ? Les ' + tournee.colis_count + ' colis passeront « En livraison ».';

        if (!window.confirm(question)) {
            return;
        }

        router.post(
            route('livreur.tournees.demarrer', tournee.id),
            {},
            {
                preserveScroll: true,
                // Succès : on ouvre directement la tournée pour commencer les livraisons
                onSuccess: () => router.visit(route('livreur.tournees.show', tournee.id)),
            },
        );
    };

    return (
        <AuthenticatedLayout
            header={<EnTete titre="Mes tournées" description="Les tournées à effectuer. Une tournée terminée disparaît de cette liste." />}
        >
            <Head title="Mes tournées" />

            <div className="mx-auto max-w-2xl">
                {messages.length > 0 && (
                    <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                        {messages.map((message, i) => (
                            <div key={i}>{message}</div>
                        ))}
                    </div>
                )}

                <div className="space-y-4">
                    {tournees.data.map((tournee) => {
                        const quand = jour(tournee.date);
                        const enCours = tournee.statut === 'EN_COURS';
                        const traites = tournee.colis_count - tournee.restants_count;
                        const retard = tournee.statut === 'PLANIFIEE' && quand.ecart < 0;

                        return (
                            <Carte key={tournee.id} className="overflow-hidden">
                                <div className="p-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-lg font-semibold capitalize text-slate-900">{quand.libelle}</p>
                                            <p className="text-sm text-slate-500">
                                                {tournee.creneau} · {tournee.reference}
                                            </p>
                                        </div>
                                        <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                                    </div>

                                    <p className="mt-3 text-sm text-slate-700">
                                        <strong>{tournee.colis_count}</strong> colis
                                        {enCours && <> · {tournee.restants_count} à traiter</>}
                                    </p>

                                    {enCours && tournee.colis_count > 0 && (
                                        <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                className="h-full rounded-full bg-green-500 transition-all"
                                                style={{ width: (traites / tournee.colis_count) * 100 + '%' }}
                                            />
                                        </div>
                                    )}

                                    {retard && (
                                        <p className="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                                            Date dépassée : cette tournée peut tout de même être démarrée.
                                        </p>
                                    )}
                                </div>

                                <div className="border-t border-slate-100 p-3">
                                    {tournee.statut === 'PLANIFIEE' && tournee.colis_count > 0 && (
                                        <div className="grid grid-cols-3 gap-2">
                                            <Link
                                                href={route('livreur.tournees.show', tournee.id)}
                                                className="flex h-12 items-center justify-center rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                Détail
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => demarrer(tournee)}
                                                className="col-span-2 h-12 rounded-xl bg-green-700 text-base font-semibold text-white shadow hover:bg-green-600"
                                            >
                                                Démarrer
                                            </button>
                                        </div>
                                    )}

                                    {tournee.statut === 'PLANIFIEE' && tournee.colis_count === 0 && (
                                        <p className="px-2 py-3 text-center text-sm text-slate-500">Aucun colis affecté pour l'instant.</p>
                                    )}

                                    {enCours && (
                                        <Link
                                            href={route('livreur.tournees.show', tournee.id)}
                                            className="flex h-12 items-center justify-center rounded-xl bg-blue-800 text-base font-semibold text-white shadow hover:bg-blue-700"
                                        >
                                            Continuer la tournée
                                        </Link>
                                    )}
                                </div>
                            </Carte>
                        );
                    })}

                    {tournees.data.length === 0 && (
                        <Carte className="p-10 text-center">
                            <p className="text-lg font-semibold text-slate-900">Aucune tournée à effectuer</p>
                            <p className="mt-1 text-sm text-slate-500">Vos prochaines tournées apparaîtront ici dès que l'agence vous les affecte.</p>
                        </Carte>
                    )}
                </div>

                <Pagination links={tournees.links} />
            </div>
        </AuthenticatedLayout>
    );
}