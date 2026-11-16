import { Bouton, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

// L'adresse de l'agence est un texte ; les coefficients acceptent des décimales ; les autres paramètres sont des entiers
const TEXTES = ['adresse_agence'];
const PAS = { coef_express: '0.01', coef_urgente: '0.01' };
const UNITES = {
    coef_express: '×',
    coef_urgente: '×',
    supplement_par_kg: 'Ar par kg',
    delai_standard_heures: 'heures',
    delai_express_heures: 'heures',
};

const SECTIONS = [
    {
        titre: "L'agence",
        description: 'Point de départ de toutes les livraisons. Elle préremplit le point de prise en charge des commandes.',
        cles: ['adresse_agence'],
    },
    {
        titre: 'Tarification',
        description: 'Appliqués au calcul du prix. Les tranches de poids se règlent dans « Tarifs », le tarif de base dans « Zones ».',
        cles: ['coef_express', 'coef_urgente', 'supplement_par_kg'],
    },
    {
        titre: 'Délais de livraison',
        description: 'Au-delà de ces délais, un colis est signalé en retard.',
        cles: ['delai_standard_heures', 'delai_express_heures'],
    },
];

export default function Edit({ parametres }) {
    const { data, setData, put, processing, errors } = useForm({
        valeurs: Object.fromEntries(parametres.map((p) => [p.cle, p.valeur])),
    });

    const modifier = (cle, valeur) => setData('valeurs', { ...data.valeurs, [cle]: valeur });

    const soumettre = (e) => {
        e.preventDefault();
        put(route('admin.parametres.update'));
    };

    // Les paramètres que les sections ne connaissent pas ne sont jamais perdus
    const connus = SECTIONS.flatMap((section) => section.cles);
    const autres = parametres.filter((p) => !connus.includes(p.cle)).map((p) => p.cle);
    const sections = autres.length ? [...SECTIONS, { titre: 'Autres paramètres', description: null, cles: autres }] : SECTIONS;

    const parCle = Object.fromEntries(parametres.map((p) => [p.cle, p]));

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Paramètres"
                    description="Valeurs modifiables par l'administrateur. Elles s'appliquent aux nouvelles commandes ; le montant d'une commande déjà payée ne change pas."
                />
            }
        >
            <Head title="Paramètres" />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                {sections.map((section) => {
                    const lignes = section.cles.map((cle) => parCle[cle]).filter(Boolean);

                    if (lignes.length === 0) {
                        return null;
                    }

                    return (
                        <Carte key={section.titre} className="p-6">
                            <h3 className="font-semibold text-slate-900">{section.titre}</h3>
                            {section.description && <p className="mt-1 text-sm text-slate-500">{section.description}</p>}

                            <div className="mt-5 space-y-5">
                                {lignes.map((p) => {
                                    const texte = TEXTES.includes(p.cle);
                                    const unite = UNITES[p.cle];

                                    return (
                                        <Champ key={p.cle} id={p.cle} libelle={p.description} erreur={errors[`valeurs.${p.cle}`]}>
                                            <div className="relative">
                                                <input
                                                    id={p.cle}
                                                    type={texte ? 'text' : 'number'}
                                                    {...(texte ? { maxLength: 100 } : { min: '0', step: PAS[p.cle] ?? '1' })}
                                                    className={CLASSE_CHAMP + (unite ? ' pr-24' : '')}
                                                    value={data.valeurs[p.cle]}
                                                    onChange={(e) => modifier(p.cle, e.target.value)}
                                                />
                                                {unite && (
                                                    <span className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-sm text-slate-400">
                                                        {unite}
                                                    </span>
                                                )}
                                            </div>
                                        </Champ>
                                    );
                                })}
                            </div>
                        </Carte>
                    );
                })}

                <Bouton type="submit" disabled={processing}>
                    Enregistrer
                </Bouton>
            </form>
        </AuthenticatedLayout>
    );
}