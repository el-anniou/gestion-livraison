import ChampsCompte from '@/Components/ChampsCompte';
import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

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
        <AuthenticatedLayout
            header={<EnTete titre={titre} description="Le téléphone est obligatoire : l'agence et les livreurs s'en servent pour joindre le client." />}
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                <Carte className="space-y-5 p-6">
                    <ChampsCompte data={data} setData={setData} errors={errors} creation={!client} />

                    <Champ id="adresse" libelle="Adresse" erreur={errors.adresse}>
                        <input id="adresse" className={CLASSE_CHAMP} value={data.adresse} onChange={(e) => setData('adresse', e.target.value)} />
                    </Champ>
                </Carte>

                <Carte className="p-6">
                    <Champ
                        id="statut"
                        libelle="Statut du compte"
                        aide="Un client inactif ne peut plus se connecter. Ses commandes en cours continuent."
                        erreur={errors.statut}
                    >
                        <select id="statut" className={CLASSE_CHAMP} value={data.statut} onChange={(e) => setData('statut', e.target.value)}>
                            {Object.entries(statuts).map(([valeur, libelle]) => (
                                <option key={valeur} value={valeur}>
                                    {libelle}
                                </option>
                            ))}
                        </select>
                    </Champ>
                </Carte>

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        Enregistrer
                    </Bouton>
                    <BoutonLien href={client ? route('gestion.clients.show', client.id) : route('gestion.clients.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}