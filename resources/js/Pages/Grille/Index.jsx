import { BoutonLien, Carte, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head } from '@inertiajs/react';

/** 0,5 s'écrit « 0,5 » ; 2 s'écrit « 2 ». */
const kg = (valeur) => String(Number(valeur)).replace('.', ',');

/** 72 h s'écrit « 3 jours » ; 24 h « 1 jour » ; 36 h « 36 h ». */
const delai = (heures) => {
    if (heures % 24 === 0) {
        const jours = heures / 24;

        return jours + (jours > 1 ? ' jours' : ' jour');
    }

    return heures + ' h';
};

/** 1,5 s'écrit « × 1,5 ». */
const coefficient = (valeur) => '× ' + String(valeur).replace('.', ',');

function Etape({ numero, titre, children }) {
    return (
        <li className="flex gap-4">
            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-800">
                {numero}
            </span>
            <span>
                <span className="block font-medium text-slate-900">{titre}</span>
                <span className="block text-sm text-slate-600">{children}</span>
            </span>
        </li>
    );
}

export default function Index({ zones, tranches, regles, exemple }) {
    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Tarifs et zones"
                    description="Les arrondissements d'Antananarivo desservis, leur tarif de base et le prix d'un colis selon son poids. Le prix définitif est confirmé par l'agence à l'enregistrement des colis."
                    actions={<BoutonLien href={route('commandes.create')}>Nouvelle commande</BoutonLien>}
                />
            }
        >
            <Head title="Tarifs et zones" />

            {/* Les zones */}
            <section>
                <h3 className="mb-3 text-lg font-semibold text-slate-900">Zones de livraison</h3>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {zones.map((zone) => (
                        <Carte key={zone.id} className="flex flex-col p-5">
                            <div className="flex items-start justify-between gap-3">
                                <h4 className="font-semibold text-slate-900">{zone.nom}</h4>
                                <div className="text-right">
                                    <p className="text-lg font-semibold text-blue-800">{ar(zone.tarif_base)}</p>
                                    <p className="text-xs text-slate-500">tarif de base</p>
                                </div>
                            </div>

                            {zone.description && <p className="mt-3 flex-1 text-sm text-slate-600">{zone.description}</p>}

                            {zone.exemple_standard !== null && (
                                <div className="mt-4 rounded-xl bg-slate-50 p-3 text-sm">
                                    <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Un colis de 2 kg</p>
                                    <div className="mt-1 flex justify-between text-slate-700">
                                        <span>Standard</span>
                                        <span className="font-medium text-slate-900">{ar(zone.exemple_standard)}</span>
                                    </div>
                                    {zone.exemple_express !== null && (
                                        <div className="flex justify-between text-slate-700">
                                            <span>Express</span>
                                            <span className="font-medium text-slate-900">{ar(zone.exemple_express)}</span>
                                        </div>
                                    )}
                                </div>
                            )}

                            {zone.tranches_propres.length > 0 && (
                                <div className="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                    <p className="font-medium">Tarifs particuliers à cette zone</p>
                                    <ul className="mt-1 space-y-0.5">
                                        {zone.tranches_propres.map((t, i) => (
                                            <li key={i} className="flex justify-between">
                                                <span>
                                                    {kg(t.min)} – {kg(t.max)} kg
                                                </span>
                                                <span className="font-medium">{ar(t.prix)}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </Carte>
                    ))}

                    {zones.length === 0 && (
                        <Carte className="p-8 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Aucune zone n'est ouverte pour le moment.</Carte>
                    )}
                </div>
            </section>

            {/* Les tranches de poids */}
            <section className="mt-10 grid gap-6 lg:grid-cols-2">
                <div>
                    <h3 className="mb-3 text-lg font-semibold text-slate-900">Prix d'un colis selon son poids</h3>

                    <Tableau
                        entetes={[{ libelle: 'Poids du colis' }, { libelle: 'Prix', droite: true }]}
                        vide={tranches.length === 0}
                        messageVide="Aucune tranche de poids n'est définie."
                    >
                        {tranches.map((t, i) => (
                            <tr key={i}>
                                <td className="px-5 py-3 text-slate-700">
                                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-800">
                                        {kg(t.min)} – {kg(t.max)} kg
                                    </span>
                                </td>
                                <td className="px-5 py-3 text-right font-medium text-slate-900">{ar(t.prix)}</td>
                            </tr>
                        ))}
                        {regles.seuil_supplement !== null && (
                            <tr className="bg-slate-50">
                                <td className="px-5 py-3 text-slate-700">Au-delà de {kg(regles.seuil_supplement)} kg</td>
                                <td className="px-5 py-3 text-right text-slate-700">
                                    + {ar(regles.supplement_par_kg)} par kilo entamé
                                </td>
                            </tr>
                        )}
                    </Tableau>

                    <p className="mt-2 text-xs text-slate-500">
                        Un colis de 1 kg exactement appartient à la tranche « 0 – 1 kg » : la borne haute est incluse.
                    </p>
                </div>

                <div>
                    <h3 className="mb-3 text-lg font-semibold text-slate-900">Comment le prix est calculé</h3>

                    <Carte className="p-6">
                        <ol className="space-y-5">
                            <Etape numero="1" titre="Le tarif de base de la zone">
                                Compté <strong>une seule fois</strong> par commande, quel que soit le nombre de colis.
                            </Etape>
                            <Etape numero="2" titre="Le prix de chaque colis">
                                Selon son <strong>poids</strong>, d'après le tableau ci-contre.
                            </Etape>
                            <Etape numero="3" titre="Express ou urgent">
                                Livraison express : <strong>{coefficient(regles.coef_express)}</strong>. Commande urgente :{' '}
                                <strong>{coefficient(regles.coef_urgente)}</strong>. Si les deux s'appliquent, le plus élevé est retenu.
                            </Etape>
                        </ol>

                        <div className="mt-6 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 text-sm">
                            <div className="rounded-xl bg-slate-50 p-3">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Standard</p>
                                <p className="mt-0.5 font-semibold text-slate-900">{delai(regles.delai_standard_heures)}</p>
                            </div>
                            <div className="rounded-xl bg-slate-50 p-3">
                                <p className="text-xs font-medium uppercase tracking-wide text-slate-500">Express</p>
                                <p className="mt-0.5 font-semibold text-slate-900">{delai(regles.delai_express_heures)}</p>
                            </div>
                        </div>
                        <p className="mt-2 text-xs text-slate-500">Délais de livraison, à compter de la prise en charge.</p>
                    </Carte>
                </div>
            </section>

            {/* Un exemple chiffré */}
            {exemple && (
                <section className="mt-10">
                    <h3 className="mb-3 text-lg font-semibold text-slate-900">Exemple</h3>

                    <Carte className="max-w-2xl p-6">
                        <p className="text-sm text-slate-600">
                            Une commande de deux colis ({exemple.poids.map(kg).join(' kg et ')} kg) en livraison standard, dans le{' '}
                            <strong>{exemple.zone}</strong> :
                        </p>

                        <table className="mt-4 min-w-full text-sm">
                            <tbody className="divide-y divide-slate-100">
                                {exemple.lignes.map((ligne, i) => (
                                    <tr key={i}>
                                        <td className="py-2 text-slate-700">{ligne.libelle}</td>
                                        <td className="py-2 text-right text-slate-900">{ar(ligne.montant)}</td>
                                    </tr>
                                ))}
                                <tr>
                                    <td className="py-2 font-semibold text-slate-900">Total</td>
                                    <td className="py-2 text-right text-lg font-semibold text-blue-800">{ar(exemple.montant)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Carte>
                </section>
            )}
        </AuthenticatedLayout>
    );
}