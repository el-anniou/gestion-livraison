import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import OngletsTournees from '@/Components/OngletsTournees';
import SelectInput from '@/Components/SelectInput';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';

const BOUTON = 'rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white ';

export default function Index({ commandes, tournees, livreurs, zones, filtres, a_affecter_total, tournee_preselection }) {
    const { errors: erreursPage } = usePage().props;
    const messages = Object.values(erreursPage).filter((message) => typeof message === 'string');

    const { data, setData, post, processing, errors } = useForm({
        commandes: [],
        // Venant de la fiche d'une tournée : elle est déjà choisie
        mode: tournee_preselection || tournees.length > 0 ? 'existante' : 'nouvelle',
        tournee_id: tournee_preselection ?? '',
        livreur_id: '',
        // Date locale du poste (et non UTC) : évite un décalage d'un jour tôt le matin
        date_tournee: new Date().toLocaleDateString('en-CA'),
        heure_depart: '08:00',
        heure_fin: '12:00',
    });

    const basculer = (id) => {
        setData('commandes', data.commandes.includes(id) ? data.commandes.filter((x) => x !== id) : [...data.commandes, id]);
    };

    const toutes = commandes.length > 0 && data.commandes.length === commandes.length;

    const basculerToutes = () => setData('commandes', toutes ? [] : commandes.map((c) => c.id));

    const filtrerZone = (e) => {
        const parametres = {
            ...(e.target.value ? { zone: e.target.value } : {}),
            ...(data.tournee_id ? { tournee: data.tournee_id } : {}),
        };

        router.get(route('gestion.affectation.index'), parametres, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['commandes', 'filtres'],
        });
    };

    const affecter = (e) => {
        e.preventDefault();
        post(route('gestion.affectation.store'), { preserveScroll: true });
    };

    const poidsTotal = commandes
        .filter((c) => data.commandes.includes(c.id))
        .reduce((somme, c) => somme + c.poids, 0);

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">Tournées</h2>}>
            <Head title="Commandes à affecter" />

            <OngletsTournees actif="affecter" aAffecter={a_affecter_total} />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-md bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            <form onSubmit={affecter} className="space-y-6">
                <section>
                    <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <h3 className="text-lg font-semibold text-gray-800">Commandes prêtes à partir ({commandes.length})</h3>
                        <SelectInput value={filtres.zone ?? ''} onChange={filtrerZone}>
                            <option value="">Toutes les zones</option>
                            {zones.map((zone) => (
                                <option key={zone.id} value={zone.id}>
                                    {zone.nom}
                                </option>
                            ))}
                        </SelectInput>
                    </div>
                    <p className="mb-2 text-xs text-gray-500">
                        Commandes confirmées dont tous les colis sont à l'agence (ou en échec de livraison), et qui ne sont
                        dans aucune tournée active. Elles partent entières, pour une seule livraison.
                    </p>

                    <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">
                                        <Checkbox checked={toutes} onChange={basculerToutes} />
                                    </th>
                                    <th className="px-4 py-3">Commande</th>
                                    <th className="px-4 py-3">Client</th>
                                    <th className="px-4 py-3">Zone</th>
                                    <th className="px-4 py-3">Adresse de livraison</th>
                                    <th className="px-4 py-3 text-right">Colis</th>
                                    <th className="px-4 py-3 text-right">Poids</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {commandes.map((c) => (
                                    <tr key={c.id}>
                                        <td className="px-4 py-3">
                                            <Checkbox checked={data.commandes.includes(c.id)} onChange={() => basculer(c.id)} />
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">{c.reference}</td>
                                        <td className="px-4 py-3">{c.client}</td>
                                        <td className="px-4 py-3">{c.zone}</td>
                                        <td className="px-4 py-3">{c.adresse}</td>
                                        <td className="px-4 py-3 text-right">{c.nb_colis}</td>
                                        <td className="px-4 py-3 text-right">{c.poids} kg</td>
                                    </tr>
                                ))}
                                {commandes.length === 0 && (
                                    <tr>
                                        <td colSpan="7" className="px-4 py-6 text-center text-gray-500">
                                            Aucune commande prête : tous les colis d'une commande doivent être arrivés à l'agence.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <InputError message={errors.commandes} className="mt-2" />
                </section>

                {commandes.length > 0 && (
                    <section className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-gray-800">Destination</h3>

                        <div className="flex flex-wrap gap-6 text-sm text-gray-700">
                            <label className="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="mode"
                                    value="existante"
                                    checked={data.mode === 'existante'}
                                    onChange={() => setData('mode', 'existante')}
                                    disabled={tournees.length === 0}
                                />
                                Tournée planifiée existante
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="mode"
                                    value="nouvelle"
                                    checked={data.mode === 'nouvelle'}
                                    onChange={() => setData('mode', 'nouvelle')}
                                />
                                Nouvelle tournée
                            </label>
                        </div>

                        {data.mode === 'existante' && (
                            <div>
                                <InputLabel htmlFor="tournee_id" value="Tournée" />
                                <SelectInput
                                    id="tournee_id"
                                    className="mt-1 block w-full"
                                    value={data.tournee_id}
                                    onChange={(e) => setData('tournee_id', e.target.value)}
                                >
                                    <option value="">Choisir une tournée</option>
                                    {tournees.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.libelle}
                                        </option>
                                    ))}
                                </SelectInput>
                                <InputError message={errors.tournee_id} className="mt-2" />
                            </div>
                        )}

                        {data.mode === 'nouvelle' && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <InputLabel htmlFor="livreur_id" value="Livreur (actif)" />
                                    <SelectInput
                                        id="livreur_id"
                                        className="mt-1 block w-full"
                                        value={data.livreur_id}
                                        onChange={(e) => setData('livreur_id', e.target.value)}
                                    >
                                        <option value="">Choisir un livreur</option>
                                        {livreurs.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.libelle}
                                            </option>
                                        ))}
                                    </SelectInput>
                                    <InputError message={errors.livreur_id} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="date_tournee" value="Date" />
                                    <TextInput
                                        id="date_tournee"
                                        type="date"
                                        className="mt-1 block w-full"
                                        value={data.date_tournee}
                                        onChange={(e) => setData('date_tournee', e.target.value)}
                                    />
                                    <InputError message={errors.date_tournee} className="mt-2" />
                                </div>
                                <div className="grid grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel htmlFor="heure_depart" value="Départ" />
                                        <TextInput
                                            id="heure_depart"
                                            type="time"
                                            className="mt-1 block w-full"
                                            value={data.heure_depart}
                                            onChange={(e) => setData('heure_depart', e.target.value)}
                                        />
                                        <InputError message={errors.heure_depart} className="mt-2" />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="heure_fin" value="Fin" />
                                        <TextInput
                                            id="heure_fin"
                                            type="time"
                                            className="mt-1 block w-full"
                                            value={data.heure_fin}
                                            onChange={(e) => setData('heure_fin', e.target.value)}
                                        />
                                        <InputError message={errors.heure_fin} className="mt-2" />
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center gap-4">
                            <button
                                type="submit"
                                disabled={processing || data.commandes.length === 0}
                                className={BOUTON + 'bg-gray-800 hover:bg-gray-700 disabled:opacity-50'}
                            >
                                {data.mode === 'nouvelle' ? 'Créer la tournée et affecter' : 'Affecter'} ({data.commandes.length})
                            </button>
                            {data.commandes.length > 0 && (
                                <span className="text-sm text-gray-600">Poids total : {poidsTotal} kg</span>
                            )}
                        </div>
                    </section>
                )}
            </form>
        </AuthenticatedLayout>
    );
}