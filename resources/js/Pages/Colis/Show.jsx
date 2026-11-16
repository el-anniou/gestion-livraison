import StatutBadge from '@/Components/StatutBadge';
import { Carte } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link } from '@inertiajs/react';

function Info({ libelle, children }) {
    return (
        <div>
            <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{libelle}</dt>
            <dd className="mt-0.5 text-sm font-medium text-slate-900">{children}</dd>
        </div>
    );
}

export default function Show({ colis, commande, historique }) {
    const dimensions = [colis.longueur, colis.largeur, colis.hauteur].every((d) => d !== null)
        ? Number(colis.longueur) + ' × ' + Number(colis.largeur) + ' × ' + Number(colis.hauteur) + ' cm'
        : 'Non renseignées';

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link
                        href={route('commandes.show', commande.id)}
                        className="text-sm text-slate-500 hover:text-slate-700 hover:underline"
                    >
                        ← Commande {commande.reference}
                    </Link>

                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <h2 className="text-xl font-semibold leading-tight text-slate-900">{colis.reference}</h2>
                        <StatutBadge valeur={colis.statut} libelle={colis.statut_libelle} />
                    </div>
                </div>
            }
        >
            <Head title={colis.reference} />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Carte className="p-6">
                        <h3 className="font-semibold text-slate-900">Le colis</h3>

                        <dl className="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            <Info libelle="Description">{colis.description}</Info>
                            <Info libelle="Poids">{Number(colis.poids)} kg</Info>
                            <Info libelle="Dimensions">{dimensions}</Info>
                            <Info libelle="Valeur déclarée">{ar(colis.valeur_declaree)}</Info>
                            <Info libelle="Fragile">{colis.fragile ? 'Oui' : 'Non'}</Info>
                        </dl>
                    </Carte>

                    <Carte className="p-6">
                        <h3 className="font-semibold text-slate-900">Destination</h3>

                        <dl className="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                            <Info libelle="Commande">
                                <Link href={route('commandes.show', commande.id)} className="text-blue-700 hover:underline">
                                    {commande.reference}
                                </Link>
                            </Info>
                            <Info libelle="Client">
                                {commande.client}
                                <span className="block text-xs font-normal text-slate-500">{commande.telephone}</span>
                            </Info>
                            <div className="sm:col-span-2">
                                <Info libelle="Adresse de livraison">{commande.adresse_destination}</Info>
                            </div>
                        </dl>
                    </Carte>
                </div>

                <Carte className="p-6">
                    <h3 className="font-semibold text-slate-900">Historique</h3>

                    <ol className="relative ml-2 mt-5 border-l-2 border-slate-200">
                        {historique.map((ligne, i) => {
                            const dernier = i === historique.length - 1;

                            return (
                                <li key={ligne.id} className="relative pb-6 pl-6 last:pb-0">
                                    <span
                                        className={
                                            'absolute -left-[9px] top-1 h-4 w-4 rounded-full border-2 border-white ' +
                                            (dernier ? 'bg-blue-700 ring-4 ring-blue-100' : 'bg-slate-300')
                                        }
                                    />
                                    <p className={'text-sm ' + (dernier ? 'font-semibold text-slate-900' : 'font-medium text-slate-700')}>
                                        {ligne.nouveau}
                                    </p>
                                    <p className="text-xs text-slate-500">
                                        {ligne.date} · {ligne.auteur}
                                    </p>
                                    {ligne.ancien && <p className="text-xs text-slate-400">depuis « {ligne.ancien} »</p>}
                                </li>
                            );
                        })}
                    </ol>
                </Carte>
            </div>
        </AuthenticatedLayout>
    );
}