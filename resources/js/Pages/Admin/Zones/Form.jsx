import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function Form({ zone, statuts }) {
    const modification = !!zone;

    const { data, setData, post, put, processing, errors } = useForm({
        nom: zone?.nom ?? '',
        description: zone?.description ?? '',
        tarif_base: zone?.tarif_base ?? '',
        statut: zone?.statut ?? 'ACTIF',
    });

    const soumettre = (e) => {
        e.preventDefault();

        if (modification) {
            put(route('admin.zones.update', zone.id));
        } else {
            post(route('admin.zones.store'));
        }
    };

    const titre = modification ? 'Modifier ' + zone.nom : 'Nouvelle zone';

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={titre}
                    description="Le tarif de base est compté une seule fois par commande, quel que soit le nombre de colis."
                />
            }
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                <Carte className="space-y-6 p-6">
                    <Champ id="nom" libelle="Nom de la zone" erreur={errors.nom}>
                        <input
                            id="nom"
                            className={CLASSE_CHAMP}
                            value={data.nom}
                            onChange={(e) => setData('nom', e.target.value)}
                            placeholder="Ex. 1er arrondissement"
                            autoFocus
                        />
                    </Champ>

                    <Champ
                        id="description"
                        libelle="Description"
                        aide="Les quartiers couverts : ils aident à retrouver la bonne zone d'après une adresse."
                        erreur={errors.description}
                    >
                        <textarea
                            id="description"
                            rows="3"
                            className={CLASSE_CHAMP}
                            value={data.description ?? ''}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Champ>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="tarif_base" libelle="Tarif de base (Ar)" erreur={errors.tarif_base}>
                            <input
                                id="tarif_base"
                                type="number"
                                min="0"
                                step="1"
                                className={CLASSE_CHAMP}
                                value={data.tarif_base}
                                onChange={(e) => setData('tarif_base', e.target.value)}
                            />
                        </Champ>

                        <Champ id="statut" libelle="Statut" erreur={errors.statut}>
                            <select
                                id="statut"
                                className={CLASSE_CHAMP}
                                value={data.statut}
                                onChange={(e) => setData('statut', e.target.value)}
                            >
                                {Object.entries(statuts).map(([valeur, libelle]) => (
                                    <option key={valeur} value={valeur}>
                                        {libelle}
                                    </option>
                                ))}
                            </select>
                        </Champ>
                    </div>
                </Carte>

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        Enregistrer
                    </Bouton>
                    <BoutonLien href={route('admin.zones.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}