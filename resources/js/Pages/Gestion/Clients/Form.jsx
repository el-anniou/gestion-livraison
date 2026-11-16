import ChampsCompte from '@/Components/ChampsCompte';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({ client, statuts }) {
    const { data, setData, post, put, processing, errors } = useForm({
        nom: client?.nom ?? '',
        prenom: client?.prenom ?? '',
        email: client?.email ?? '',
        telephone: client?.telephone ?? '',
        password: '',
        password_confirmation: '',
        adresse: client?.adresse ?? '',
        statut: client?.statut ?? 'ACTIF',
    });

    const soumettre = (e) => {
        e.preventDefault();
        if (client) {
            put(route('gestion.clients.update', client.id));
        } else {
            post(route('gestion.clients.store'));
        }
    };

    const titre = client ? `Modifier ${client.prenom} ${client.nom}` : 'Nouveau client';

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">{titre}</h2>}>
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm">
                <ChampsCompte data={data} setData={setData} errors={errors} creation={!client} />

                <div>
                    <InputLabel htmlFor="adresse" value="Adresse" />
                    <TextInput
                        id="adresse"
                        className="mt-1 block w-full"
                        value={data.adresse}
                        onChange={(e) => setData('adresse', e.target.value)}
                    />
                    <InputError message={errors.adresse} className="mt-2" />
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
                        Un client inactif ne peut plus se connecter. Ses commandes en cours continuent.
                    </p>
                    <InputError message={errors.statut} className="mt-2" />
                </div>

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>Enregistrer</PrimaryButton>
                    <Link
                        href={client ? route('gestion.clients.show', client.id) : route('gestion.clients.index')}
                        className="text-sm text-gray-600 hover:underline"
                    >
                        Annuler
                    </Link>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}