import EncaissementsTournee from '@/Components/EncaissementsTournee';
import CarteColis from '@/Components/Livreur/CarteColis';
import FeuilleBas from '@/Components/Livreur/FeuilleBas';
import { FormEchec, FormLivraison } from '@/Components/Livreur/FormulairesColis';
import StatutBadge from '@/Components/StatutBadge';
import { Carte } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Show({ tournee, colis, commandes, modes, motifs, droits }) {
    const { errors } = usePage().props;
    const messages = Object.values(errors).filter((message) => typeof message === 'string');

    // La feuille ouverte : { type: 'livraison' | 'echec', colis }
    const [feuille, setFeuille] = useState(null);

    const total = colis.length;
    const livres = colis.filter((c) => c.statut === 'LIVRE').length;
    const echecs = colis.filter((c) => c.statut === 'ECHEC_LIVRAISON').length;
    const restants = droits.restants;
    const pourcent = (n) => (total ? (n / total) * 100 : 0);

    const aTraiter = colis.filter((c) => c.a_traiter);
    const traites = colis.filter((c) => !c.a_traiter);
    const enCours = tournee.statut === 'EN_COURS';

    // Tous les colis sont traités, mais des commandes livrées restent à encaisser : la tournée ne peut pas se terminer
    const refsAEncaisser = droits.a_encaisser_refs ?? [];
    const encaisserAvant = enCours && restants === 0 && refsAEncaisser.length > 0;

    const allerAuxEncaissements = () => document.getElementById('encaissements')?.scrollIntoView({ behavior: 'smooth', block: 'start' });

    const demarrer = () => {
        if (window.confirm('Démarrer la tournée ? Les ' + total + ' colis passeront « En livraison ».')) {
            router.post(route('livreur.tournees.demarrer', tournee.id), {}, { preserveScroll: true });
        }
    };

    const terminer = () => {
        if (window.confirm('Terminer la tournée ? Tous les colis ont été traités.')) {
            router.post(route('livreur.tournees.terminer', tournee.id), {}, { preserveScroll: true });
        }
    };

    const fermer = () => setFeuille(null);

    const actionFixe = droits.demarrer || droits.terminer || encaisserAvant;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link href={route('livreur.tournees.index')} className="text-sm text-slate-500 hover:text-slate-700 hover:underline">
                        ← Mes tournées
                    </Link>
                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <h2 className="text-xl font-semibold leading-tight text-slate-900">{tournee.reference}</h2>
                        <StatutBadge valeur={tournee.statut} libelle={tournee.statut_libelle} />
                    </div>
                    <p className="mt-1 text-sm text-slate-500">
                        {tournee.date} · {tournee.creneau}
                    </p>
                </div>
            }
        >
            <Head title={tournee.reference} />

            <div className={'mx-auto max-w-2xl ' + (actionFixe ? 'pb-28' : '')}>
                {!feuille && messages.length > 0 && (
                    <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                        {messages.map((message, i) => (
                            <div key={i}>{message}</div>
                        ))}
                    </div>
                )}

                {/* Progression */}
                <Carte className="p-5">
                    <div className="grid grid-cols-3 text-center">
                        <div>
                            <p className="text-2xl font-semibold text-green-700">{livres}</p>
                            <p className="text-xs text-slate-500">livrés</p>
                        </div>
                        <div>
                            <p className="text-2xl font-semibold text-red-600">{echecs}</p>
                            <p className="text-xs text-slate-500">échecs</p>
                        </div>
                        <div>
                            <p className="text-2xl font-semibold text-slate-900">{enCours ? restants : total - livres - echecs}</p>
                            <p className="text-xs text-slate-500">à traiter</p>
                        </div>
                    </div>

                    <div className="mt-4 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <span className="bg-green-500 transition-all" style={{ width: pourcent(livres) + '%' }} />
                        <span className="bg-red-500 transition-all" style={{ width: pourcent(echecs) + '%' }} />
                    </div>

                    {tournee.statut === 'TERMINEE' && (
                        <p className="mt-4 rounded-xl bg-green-50 px-3 py-2 text-center text-sm font-medium text-green-800">Tournée terminée.</p>
                    )}
                    {tournee.statut === 'PLANIFIEE' && total === 0 && (
                        <p className="mt-4 rounded-xl bg-slate-50 px-3 py-2 text-center text-sm text-slate-600">Aucun colis affecté pour l'instant.</p>
                    )}
                    {encaisserAvant && (
                        <p className="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-center text-sm font-medium text-amber-900">
                            Tous les colis sont traités. Encaissez d'abord {refsAEncaisser.length > 1 ? 'les commandes livrées' : 'la commande livrée'}{' '}
                            ({refsAEncaisser.join(', ')}) pour pouvoir terminer la tournée.
                        </p>
                    )}
                    {droits.terminer && (
                        <p className="mt-4 rounded-xl bg-blue-50 px-3 py-2 text-center text-sm font-medium text-blue-900">
                            Tous les colis sont traités et encaissés : vous pouvez terminer la tournée.
                        </p>
                    )}
                </Carte>

                {/* Colis */}
                {enCours ? (
                    <>
                        {aTraiter.length > 0 && (
                            <section className="mt-6">
                                <h3 className="mb-3 text-lg font-semibold text-slate-900">À livrer ({aTraiter.length})</h3>
                                <div className="space-y-3">
                                    {aTraiter.map((c) => (
                                        <CarteColis
                                            key={c.id}
                                            colis={c}
                                            onLivrer={() => setFeuille({ type: 'livraison', colis: c })}
                                            onEchec={() => setFeuille({ type: 'echec', colis: c })}
                                        />
                                    ))}
                                </div>
                            </section>
                        )}

                        {traites.length > 0 && (
                            <section className="mt-8">
                                <h3 className="mb-3 text-lg font-semibold text-slate-900">Traités ({traites.length})</h3>
                                <div className="space-y-3">
                                    {traites.map((c) => (
                                        <CarteColis key={c.id} colis={c} />
                                    ))}
                                </div>
                            </section>
                        )}
                    </>
                ) : (
                    total > 0 && (
                        <section className="mt-6">
                            <h3 className="mb-3 text-lg font-semibold text-slate-900">Colis de la tournée ({total})</h3>
                            <div className="space-y-3">
                                {colis.map((c) => (
                                    <CarteColis key={c.id} colis={c} />
                                ))}
                            </div>
                        </section>
                    )
                )}

                <div id="encaissements" className="scroll-mt-20">
                    <EncaissementsTournee commandes={commandes} modes={modes} />
                </div>
            </div>

            {/* Action principale, collée en bas de l'écran */}
            {actionFixe && (
                <div className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 p-3 backdrop-blur lg:left-64">
                    <div className="mx-auto max-w-2xl">
                        {droits.demarrer && (
                            <button
                                type="button"
                                onClick={demarrer}
                                className="h-14 w-full rounded-xl bg-green-700 text-base font-semibold text-white shadow-lg hover:bg-green-600"
                            >
                                Démarrer la tournée
                            </button>
                        )}
                        {encaisserAvant && (
                            <button
                                type="button"
                                onClick={allerAuxEncaissements}
                                className="h-14 w-full rounded-xl bg-amber-600 text-base font-semibold text-white shadow-lg hover:bg-amber-500"
                            >
                                Encaisser avant de terminer ({refsAEncaisser.length})
                            </button>
                        )}
                        {droits.terminer && (
                            <button
                                type="button"
                                onClick={terminer}
                                className="h-14 w-full rounded-xl bg-blue-800 text-base font-semibold text-white shadow-lg hover:bg-blue-700"
                            >
                                Terminer la tournée
                            </button>
                        )}
                    </div>
                </div>
            )}

            <FeuilleBas ouvert={feuille?.type === 'livraison'} onFermer={fermer} titre="Confirmer la livraison">
                {feuille?.type === 'livraison' && <FormLivraison key={feuille.colis.id} tournee={tournee} colis={feuille.colis} onTermine={fermer} />}
            </FeuilleBas>

            <FeuilleBas ouvert={feuille?.type === 'echec'} onFermer={fermer} titre="Signaler un échec">
                {feuille?.type === 'echec' && (
                    <FormEchec key={feuille.colis.id} tournee={tournee} colis={feuille.colis} motifs={motifs} onTermine={fermer} />
                )}
            </FeuilleBas>
        </AuthenticatedLayout>
    );
}