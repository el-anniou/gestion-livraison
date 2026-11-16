import ChampsColis from '@/Components/ChampsColis';
import Checkbox from '@/Components/Checkbox';
import ChoixZone from '@/Components/ChoixZone';
import EstimationPrix from '@/Components/EstimationPrix';
import SelecteurClient from '@/Components/SelecteurClient';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const COLIS_VIDE = {
    description: '',
    poids: '',
    longueur: '',
    largeur: '',
    hauteur: '',
    valeur_declaree: 0,
    fragile: false,
};

const CHAMPS_COLIS = ['description', 'poids', 'longueur', 'largeur', 'hauteur', 'valeur_declaree', 'fragile'];

/** Une carte du formulaire : titre, aide, contenu. */
function Section({ titre, description, children }) {
    return (
        <Carte className="p-6">
            <h3 className="font-semibold text-slate-900">{titre}</h3>
            {description && <p className="mt-1 text-sm text-slate-500">{description}</p>}
            <div className="mt-5 space-y-5">{children}</div>
        </Carte>
    );
}

export default function Form({ commande, estClient, zones, types, priorites, adresseAgence }) {
    const modification = !!commande;

    const { data, setData, post, put, processing, errors } = useForm({
        ...(estClient || modification ? {} : { client_id: '' }),
        zone_id: commande?.zone_id ?? '',
        // Point de prise en charge : saisi par le personnel, prérempli avec l'adresse de l'agence
        ...(estClient ? {} : { adresse_depart: commande?.adresse_depart ?? adresseAgence ?? '' }),
        adresse_destination: commande?.adresse_destination ?? '',
        type_livraison: commande?.type_livraison ?? 'STANDARD',
        priorite: commande?.priorite ?? 'NORMALE',
        // Les colis sont saisis par le personnel, à la création seulement ; ensuite depuis la fiche de commande
        ...(modification || estClient ? {} : { colis: [{ ...COLIS_VIDE }] }),
        // Saisie en une étape : le personnel confirme la commande dès sa création, sauf s'il décoche la case
        ...(modification || estClient ? {} : { confirmer: true }),
    });

    const soumettre = (e) => {
        e.preventDefault();
        if (modification) {
            put(route('commandes.update', commande.id));
        } else {
            post(route('commandes.store'));
        }
    };

    const modifierColis = (index, champ, valeur) => {
        setData('colis', data.colis.map((ligne, i) => (i === index ? { ...ligne, [champ]: valeur } : ligne)));
    };

    const ajouterColis = () => setData('colis', [...data.colis, { ...COLIS_VIDE }]);

    const retirerColis = (index) => setData('colis', data.colis.filter((_, i) => i !== index));

    const erreursColis = (index) =>
        Object.fromEntries(CHAMPS_COLIS.map((champ) => [champ, errors[`colis.${index}.${champ}`]]));

    const titre = modification ? `Modifier ${commande.reference}` : 'Nouvelle commande';

    const description = modification
        ? 'Les colis se gèrent depuis la fiche de la commande.'
        : estClient
          ? "Indiquez où livrer. L'agence enregistrera ensuite vos colis (poids, dimensions…) à leur prise en charge, puis confirmera votre commande."
          : 'Saisissez la commande et ses colis : le prix s\'affiche en direct.';

    return (
        <AuthenticatedLayout header={<EnTete titre={titre} description={description} />}>
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-3xl space-y-6">
                {errors.commande && <div className="rounded-xl bg-red-50 p-3 text-sm text-red-800">{errors.commande}</div>}

                {!estClient && !modification && (
                    <Section titre="Client">
                        <SelecteurClient onChoisir={(id) => setData('client_id', id)} erreur={errors.client_id} />
                    </Section>
                )}

                <Section titre="Destination">
                    <ChoixZone zones={zones} valeur={data.zone_id} onChange={(id) => setData('zone_id', id)} erreur={errors.zone_id} />

                    <Champ id="adresse_destination" libelle="Adresse de livraison" erreur={errors.adresse_destination}>
                        <input
                            id="adresse_destination"
                            className={CLASSE_CHAMP}
                            value={data.adresse_destination}
                            onChange={(e) => setData('adresse_destination', e.target.value)}
                            placeholder="Rue, quartier, repère"
                        />
                    </Champ>

                    {!estClient && (
                        <Champ
                            id="adresse_depart"
                            libelle="Adresse de départ (point de prise en charge)"
                            aide="Par défaut, l'adresse de l'agence. Modifiez-la si les colis sont à collecter ailleurs."
                            erreur={errors.adresse_depart}
                        >
                            <input
                                id="adresse_depart"
                                className={CLASSE_CHAMP}
                                value={data.adresse_depart}
                                onChange={(e) => setData('adresse_depart', e.target.value)}
                            />
                        </Champ>
                    )}
                </Section>

                <Section
                    titre="Options de livraison"
                    description="Les livraisons express et les commandes urgentes sont majorées : le prix tient compte du plus élevé des deux coefficients."
                >
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Champ id="type_livraison" libelle="Type de livraison" erreur={errors.type_livraison}>
                            <select
                                id="type_livraison"
                                className={CLASSE_CHAMP}
                                value={data.type_livraison}
                                onChange={(e) => setData('type_livraison', e.target.value)}
                            >
                                {Object.entries(types).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </Champ>

                        <Champ id="priorite" libelle="Priorité" erreur={errors.priorite}>
                            <select
                                id="priorite"
                                className={CLASSE_CHAMP}
                                value={data.priorite}
                                onChange={(e) => setData('priorite', e.target.value)}
                            >
                                {Object.entries(priorites).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </Champ>
                    </div>
                </Section>

                {!modification && !estClient && (
                    <div className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h3 className="text-lg font-semibold text-slate-900">Colis</h3>
                            <button type="button" onClick={ajouterColis} className="text-sm font-medium text-blue-700 hover:underline">
                                + Ajouter un colis
                            </button>
                        </div>
                        {errors.colis && <p className="text-sm text-red-600">{errors.colis}</p>}

                        {data.colis.map((ligne, index) => (
                            <Carte key={index} className="p-6">
                                <div className="mb-4 flex items-center justify-between">
                                    <span className="text-sm font-semibold text-slate-700">Colis {index + 1}</span>
                                    {data.colis.length > 1 && (
                                        <button
                                            type="button"
                                            onClick={() => retirerColis(index)}
                                            className="text-sm font-medium text-red-600 hover:underline"
                                        >
                                            Retirer
                                        </button>
                                    )}
                                </div>
                                <ChampsColis
                                    valeurs={ligne}
                                    onChange={(champ, valeur) => modifierColis(index, champ, valeur)}
                                    erreurs={erreursColis(index)}
                                    prefixe={`colis_${index}_`}
                                />
                            </Carte>
                        ))}
                    </div>
                )}

                {!modification && !estClient && (
                    <EstimationPrix
                        zoneId={data.zone_id}
                        type={data.type_livraison}
                        priorite={data.priorite}
                        poids={data.colis.map((colis) => colis.poids)}
                    />
                )}

                {!modification && !estClient && (
                    <label className="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-700 shadow-sm">
                        <Checkbox checked={data.confirmer} onChange={(e) => setData('confirmer', e.target.checked)} />
                        Confirmer la commande tout de suite (les colis sont reçus à l'agence)
                    </label>
                )}

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        {modification ? 'Enregistrer' : estClient ? 'Passer la commande' : 'Enregistrer la commande'}
                    </Bouton>
                    <BoutonLien href={modification ? route('commandes.show', commande.id) : route('commandes.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}