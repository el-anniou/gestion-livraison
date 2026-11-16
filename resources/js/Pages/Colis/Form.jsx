import ChampsColis from '@/Components/ChampsColis';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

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
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">{titre}</h2>}>
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm">
                {errors.commande && <div className="rounded-md bg-red-50 p-3 text-sm text-red-800">{errors.commande}</div>}

                <ChampsColis valeurs={data} onChange={(champ, valeur) => setData(champ, valeur)} erreurs={errors} />

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>Enregistrer</PrimaryButton>
                    <Link href={route('commandes.show', commande.id)} className="text-sm text-gray-600 hover:underline">
                        Annuler
                    </Link>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}