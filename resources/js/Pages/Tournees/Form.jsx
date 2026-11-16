import { aujourdhui } from '@/Components/ChampDate';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function Form({ tournee, livreurs }) {
    const modification = !!tournee;

    const { data, setData, post, put, processing, errors } = useForm({
        livreur_id: tournee?.livreur_id ?? '',
        // À la création, la date du jour est proposée ; en modification, celle de la tournée est conservée
        date_tournee: tournee?.date_tournee ?? aujourdhui(),
        heure_depart: tournee?.heure_depart ?? '08:00',
        heure_fin: tournee?.heure_fin ?? '12:00',
    });

    const soumettre = (e) => {
        e.preventDefault();

        if (modification) {
            put(route('gestion.tournees.update', tournee.id));
        } else {
            post(route('gestion.tournees.store'));
        }
    };

    const titre = modification ? 'Modifier ' + tournee.reference : 'Nouvelle tournée';

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={titre}
                    description="Un livreur actif, un jour et un créneau. Les commandes se rattachent ensuite depuis « Commandes à affecter »."
                />
            }
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                <Carte className="space-y-6 p-6">
                    <Champ
                        id="livreur_id"
                        libelle="Livreur"
                        aide="Seuls les livreurs actifs peuvent recevoir une tournée. Deux tournées d'un même livreur ne peuvent pas se chevaucher."
                        erreur={errors.livreur_id}
                    >
                        <select
                            id="livreur_id"
                            className={CLASSE_CHAMP}
                            value={data.livreur_id}
                            onChange={(e) => setData('livreur_id', e.target.value)}
                        >
                            <option value="">Choisir un livreur</option>
                            {livreurs.map((livreur) => (
                                <option key={livreur.id} value={livreur.id}>
                                    {livreur.libelle}
                                </option>
                            ))}
                        </select>
                    </Champ>

                    <Champ id="date_tournee" libelle="Date de la tournée" erreur={errors.date_tournee}>
                        <input
                            id="date_tournee"
                            type="date"
                            className={CLASSE_CHAMP}
                            value={data.date_tournee}
                            min={modification ? undefined : aujourdhui()}
                            onChange={(e) => setData('date_tournee', e.target.value)}
                        />
                    </Champ>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="heure_depart" libelle="Heure de départ" erreur={errors.heure_depart}>
                            <input
                                id="heure_depart"
                                type="time"
                                className={CLASSE_CHAMP}
                                value={data.heure_depart}
                                onChange={(e) => setData('heure_depart', e.target.value)}
                            />
                        </Champ>

                        <Champ id="heure_fin" libelle="Heure de fin" erreur={errors.heure_fin}>
                            <input
                                id="heure_fin"
                                type="time"
                                className={CLASSE_CHAMP}
                                value={data.heure_fin}
                                onChange={(e) => setData('heure_fin', e.target.value)}
                            />
                        </Champ>
                    </div>
                </Carte>

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        {modification ? 'Enregistrer' : 'Créer la tournée'}
                    </Bouton>
                    <BoutonLien href={modification ? route('gestion.tournees.show', tournee.id) : route('gestion.tournees.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}