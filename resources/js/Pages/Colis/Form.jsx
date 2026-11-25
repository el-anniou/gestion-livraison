import ChampsColis from '@/Components/ChampsColis';
import { Bouton, BoutonLien, Carte, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function Form({ colis, commande }) {
    const { data, setData, post, put, processing, errors } = useForm({
        description: colis?.description ?? '',
        poids: colis?.poids ?? '',
        longueur: colis?.longueur ?? '',
        largeur: colis?.largeur ?? '',
        hauteur: colis?.hauteur ?? '',
        valeur_declaree: colis?.valeur_declaree ?? 0,
        fragile: colis?.fragile ?? false,
    });

    const soumettre = (e) => {
        e.preventDefault();

        if (colis) {
            put(route('colis.update', colis.id));
        } else {
            post(route('commandes.colis.store', commande.id));
        }
    };

    const titre = colis ? 'Modifier le colis' : `Ajouter un colis à ${commande.reference}`;

    return (
        <AuthenticatedLayout
            header={<EnTete titre={titre} description="Le montant de la commande est recalculé à l'enregistrement, d'après le poids du colis." />}
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                {errors.commande && <div className="rounded-xl bg-red-50 p-3 text-sm text-red-800">{errors.commande}</div>}

                <Carte className="p-6">
                    <ChampsColis valeurs={data} onChange={(champ, valeur) => setData(champ, valeur)} erreurs={errors} />
                </Carte>

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        Enregistrer
                    </Bouton>
                    <BoutonLien href={route('commandes.show', commande.id)} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}