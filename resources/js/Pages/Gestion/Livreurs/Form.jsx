import ChampsCompte from '@/Components/ChampsCompte';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({ livreur, statuts, vehicules }) {
    const { data, setData, post, put, processing, errors } = useForm({
        nom: livreur?.nom ?? '',
        prenom: livreur?.prenom ?? '',
        email: livreur?.email ?? '',
        telephone: livreur?.telephone ?? '',
        password: '',
        password_confirmation: '',
        type_vehicule: livreur?.type_vehicule ?? 'MOTO',
        numero_vehicule: livreur?.numero_vehicule ?? '',
        statut: livreur?.statut ?? 'ACTIF',
    });

    const soumettre = (e) => {
        e.preventDefault();
        if (livreur) {
            put(route('gestion.livreurs.update', livreur.id));
        } else {
            post(route('gestion.livreurs.store'));
        }
    };

    const titre = livreur ? `Modifier ${livreur.prenom} ${livreur.nom}` : 'Nouveau livreur';

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">{titre}</h2>}>
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm">
                <ChampsCompte data={data} setData={setData} errors={errors} creation={!livreur} />

                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel htmlFor="type_vehicule" value="Type de véhicule" />
                        <SelectInput
                            id="type_vehicule"
                            className="mt-1 block w-full"
                            value={data.type_vehicule}
                            onChange={(e) => setData('type_vehicule', e.target.value)}
                        >
                            {Object.entries(vehicules).map(([valeur, libelle]) => (
                                <option key={valeur} value={valeur}>
                                    {libelle}
                                </option>
                            ))}
                        </SelectInput>
                        <InputError message={errors.type_vehicule} className="mt-2" />
                    </div>
                    <div>
                        <InputLabel htmlFor="numero_vehicule" value="Numéro du véhicule" />
                        <TextInput
                            id="numero_vehicule"
                            className="mt-1 block w-full"
                            value={data.numero_vehicule}
                            onChange={(e) => setData('numero_vehicule', e.target.value)}
                        />
                        <InputError message={errors.numero_vehicule} className="mt-2" />
                    </div>
                </div>

                <div>
                    <InputLabel htmlFor="statut" value="Statut" />
                    <SelectInput
                        id="statut"
                        className="mt-1 block w-full"
                        value={data.statut}
                        onChange={(e) => setData('statut', e.target.value)}
                    >
                        {Object.entries(statuts).map(([valeur, libelle]) => (
                            <option key={valeur} value={valeur}>
                                {libelle}
                            </option>
                        ))}
                    </SelectInput>
                    <p className="mt-1 text-xs text-gray-500">
                        Un livreur inactif ou indisponible ne peut recevoir aucune nouvelle affectation. Seul un livreur
                        inactif ne peut plus se connecter.
                    </p>
                    <InputError message={errors.statut} className="mt-2" />
                </div>

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>Enregistrer</PrimaryButton>
                    <Link
                        href={livreur ? route('gestion.livreurs.show', livreur.id) : route('gestion.livreurs.index')}
                        className="text-sm text-gray-600 hover:underline"
                    >
                        Annuler
                    </Link>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}