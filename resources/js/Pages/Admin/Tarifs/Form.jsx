import { Bouton, BoutonLien, CLASSE_CHAMP, Carte, Champ, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, useForm } from '@inertiajs/react';

const nombre = (valeur) => (valeur === null || valeur === undefined || valeur === '' ? '' : Number(valeur));

export default function Form({ tarif, zones }) {
    const modification = !!tarif;

    const { data, setData, post, put, processing, errors } = useForm({
        zone_id: tarif?.zone_id ?? '',
        poids_min: nombre(tarif?.poids_min),
        poids_max: nombre(tarif?.poids_max),
        prix: tarif?.prix ?? '',
        actif: tarif?.actif ?? true,
    });

    const soumettre = (e) => {
        e.preventDefault();

        if (modification) {
            put(route('admin.tarifs.update', tarif.id));
        } else {
            post(route('admin.tarifs.store'));
        }
    };

    const zoneChoisie = zones.find((zone) => String(zone.id) === String(data.zone_id));
    const complet = data.poids_min !== '' && data.poids_max !== '' && data.prix !== '';

    const titre = modification ? 'Modifier la tranche' : 'Nouvelle tranche de poids';

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={titre}
                    description="La borne basse est exclue, la borne haute est incluse : une tranche « 1 – 3 kg » couvre de 1,01 kg à 3 kg."
                />
            }
        >
            <Head title={titre} />

            <form onSubmit={soumettre} className="max-w-2xl space-y-6">
                <Carte className="space-y-6 p-6">
                    <Champ
                        id="zone_id"
                        libelle="Zone"
                        aide="Laissez « Toutes les zones » pour une tranche générale. Une zone qui a ses propres tranches n'utilise plus les tranches générales."
                        erreur={errors.zone_id}
                    >
                        <select
                            id="zone_id"
                            className={CLASSE_CHAMP}
                            value={data.zone_id ?? ''}
                            onChange={(e) => setData('zone_id', e.target.value)}
                        >
                            <option value="">Toutes les zones (tranche générale)</option>
                            {zones.map((zone) => (
                                <option key={zone.id} value={zone.id}>
                                    {zone.nom}
                                </option>
                            ))}
                        </select>
                    </Champ>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Champ id="poids_min" libelle="Poids minimum (kg, exclu)" erreur={errors.poids_min}>
                            <input
                                id="poids_min"
                                type="number"
                                min="0"
                                step="0.01"
                                className={CLASSE_CHAMP}
                                value={data.poids_min}
                                onChange={(e) => setData('poids_min', e.target.value)}
                            />
                        </Champ>

                        <Champ id="poids_max" libelle="Poids maximum (kg, inclus)" erreur={errors.poids_max}>
                            <input
                                id="poids_max"
                                type="number"
                                min="0"
                                step="0.01"
                                className={CLASSE_CHAMP}
                                value={data.poids_max}
                                onChange={(e) => setData('poids_max', e.target.value)}
                            />
                        </Champ>
                    </div>

                    <Champ id="prix" libelle="Prix par colis (Ar)" erreur={errors.prix}>
                        <input
                            id="prix"
                            type="number"
                            min="0"
                            step="1"
                            className={CLASSE_CHAMP}
                            value={data.prix}
                            onChange={(e) => setData('prix', e.target.value)}
                        />
                    </Champ>

                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={!!data.actif}
                            onChange={(e) => setData('actif', e.target.checked)}
                            className="rounded border-slate-300 text-blue-700 shadow-sm focus:ring-blue-600"
                        />
                        Tranche active (prise en compte dans le calcul des prix)
                    </label>
                    {errors.actif && <p className="text-sm text-red-600">{errors.actif}</p>}
                </Carte>

                {complet && (
                    <div className="rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
                        <span className="font-medium">Aperçu :</span> un colis de plus de {Number(data.poids_min)} kg jusqu'à{' '}
                        {Number(data.poids_max)} kg coûte {ar(Number(data.prix))}
                        {zoneChoisie ? ' dans ' + zoneChoisie.nom : ' dans toutes les zones sans tranches propres'}.
                    </div>
                )}

                <div className="flex items-center gap-3">
                    <Bouton type="submit" disabled={processing}>
                        Enregistrer
                    </Bouton>
                    <BoutonLien href={route('admin.tarifs.index')} variante="secondaire">
                        Annuler
                    </BoutonLien>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}