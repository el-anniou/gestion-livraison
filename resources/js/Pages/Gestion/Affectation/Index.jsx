import { aujourdhui } from '@/Components/ChampDate';
import Checkbox from '@/Components/Checkbox';
import OngletsTournees from '@/Components/OngletsTournees';
import { Bouton, CLASSE_CHAMP, Carte, Champ, EnTete, Tableau } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';

/** Une option de destination, présentée comme une grande carte sélectionnable. */
function Option({ actif, desactive = false, titre, texte, onChoisir }) {
    return (
        <button
            type="button"
            onClick={onChoisir}
            disabled={desactive}
            className={
                'rounded-xl border-2 p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50 ' +
                (actif ? 'border-blue-700 bg-blue-50' : 'border-slate-200 hover:border-slate-300')
            }
        >
            <span className="block font-semibold text-slate-900">{titre}</span>
            <span className="block text-sm text-slate-500">{texte}</span>
        </button>
    );
}

export default function Index({ commandes, tournees, livreurs, zones, filtres, a_affecter_total, tournee_preselection }) {
    const { errors: erreursPage } = usePage().props;
    const messages = Object.values(erreursPage).filter((message) => typeof message === 'string');

    const { data, setData, post, processing, errors } = useForm({
        commandes: [],
        // Venant de la fiche d'une tournée : elle est déjà choisie
        mode: tournee_preselection || tournees.length > 0 ? 'existante' : 'nouvelle',
        tournee_id: tournee_preselection ?? '',
        livreur_id: '',
        date_tournee: aujourdhui(),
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

    const poidsTotal = commandes.filter((c) => data.commandes.includes(c.id)).reduce((somme, c) => somme + c.poids, 0);

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Tournées"
                    description="Cochez les commandes prêtes à partir, puis choisissez où les envoyer. Elles partent entières, pour une seule livraison."
                />
            }
        >
            <Head title="Commandes à affecter" />

            <OngletsTournees actif="affecter" aAffecter={a_affecter_total} />

            {messages.length > 0 && (
                <div className="mb-4 space-y-1 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                    {messages.map((message, i) => (
                        <div key={i}>{message}</div>
                    ))}
                </div>
            )}

            <form onSubmit={affecter} className="space-y-6">
                <section>
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <h3 className="text-lg font-semibold text-slate-900">Commandes prêtes à partir ({commandes.length})</h3>
                        <select value={filtres.zone ?? ''} onChange={filtrerZone} className={CLASSE_CHAMP + ' max-w-[16rem]'}>
                            <option value="">Toutes les zones</option>
                            {zones.map((zone) => (
                                <option key={zone.id} value={zone.id}>
                                    {zone.nom}
                                </option>
                            ))}
                        </select>
                    </div>

                    <p className="mb-3 text-xs text-slate-500">
                        Commandes confirmées dont tous les colis sont à l'agence (ou en échec de livraison), et qui ne sont dans aucune autre tournée active.
                    </p>

                    <Tableau
                        entetes={[
                            { libelle: <Checkbox checked={toutes} onChange={basculerToutes} aria-label="Tout sélectionner" /> },
                            { libelle: 'Commande' },
                            { libelle: 'Client' },
                            { libelle: 'Zone' },
                            { libelle: 'Adresse de livraison' },
                            { libelle: 'Colis', droite: true },
                            { libelle: 'Poids', droite: true },
                        ]}
                        vide={commandes.length === 0}
                        messageVide="Aucune commande prête : tous les colis d'une commande doivent être arrivés à l'agence."
                    >
                        {commandes.map((c) => (
                            <tr
                                key={c.id}
                                onClick={() => basculer(c.id)}
                                className={'cursor-pointer transition ' + (data.commandes.includes(c.id) ? 'bg-blue-50' : 'hover:bg-slate-50/60')}
                            >
                                <td className="px-5 py-3" onClick={(e) => e.stopPropagation()}>
                                    <Checkbox checked={data.commandes.includes(c.id)} onChange={() => basculer(c.id)} aria-label={'Sélectionner ' + c.reference} />
                                </td>
                                <td className="px-5 py-3 font-medium text-slate-900">{c.reference}</td>
                                <td className="px-5 py-3 text-slate-700">{c.client}</td>
                                <td className="px-5 py-3 text-slate-600">{c.zone}</td>
                                <td className="px-5 py-3 text-slate-600">{c.adresse}</td>
                                <td className="px-5 py-3 text-right text-slate-700">{c.nb_colis}</td>
                                <td className="px-5 py-3 text-right text-slate-700">{c.poids} kg</td>
                            </tr>
                        ))}
                    </Tableau>

                    {errors.commandes && <p className="mt-2 text-sm text-red-600">{errors.commandes}</p>}
                </section>

                {commandes.length > 0 && (
                    <Carte className="space-y-5 p-6">
                        <h3 className="font-semibold text-slate-900">Destination</h3>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <Option
                                actif={data.mode === 'existante'}
                                desactive={tournees.length === 0}
                                titre="Tournée planifiée existante"
                                texte={tournees.length === 0 ? 'Aucune tournée planifiée à venir' : tournees.length + ' tournée(s) peuvent encore recevoir des commandes'}
                                onChoisir={() => setData('mode', 'existante')}
                            />
                            <Option
                                actif={data.mode === 'nouvelle'}
                                titre="Nouvelle tournée"
                                texte="Choisir un livreur, un jour et un créneau"
                                onChoisir={() => setData('mode', 'nouvelle')}
                            />
                        </div>

                        {data.mode === 'existante' && (
                            <Champ id="tournee_id" libelle="Tournée" erreur={errors.tournee_id}>
                                <select id="tournee_id" className={CLASSE_CHAMP} value={data.tournee_id} onChange={(e) => setData('tournee_id', e.target.value)}>
                                    <option value="">Choisir une tournée</option>
                                    {tournees.map((t) => (
                                        <option key={t.id} value={t.id}>
                                            {t.libelle}
                                        </option>
                                    ))}
                                </select>
                            </Champ>
                        )}

                        {data.mode === 'nouvelle' && (
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <Champ id="livreur_id" libelle="Livreur (actif)" erreur={errors.livreur_id}>
                                        <select id="livreur_id" className={CLASSE_CHAMP} value={data.livreur_id} onChange={(e) => setData('livreur_id', e.target.value)}>
                                            <option value="">Choisir un livreur</option>
                                            {livreurs.map((l) => (
                                                <option key={l.id} value={l.id}>
                                                    {l.libelle}
                                                </option>
                                            ))}
                                        </select>
                                    </Champ>
                                </div>

                                <Champ id="date_tournee" libelle="Date" erreur={errors.date_tournee}>
                                    <input
                                        id="date_tournee"
                                        type="date"
                                        className={CLASSE_CHAMP}
                                        value={data.date_tournee}
                                        min={aujourdhui()}
                                        onChange={(e) => setData('date_tournee', e.target.value)}
                                    />
                                </Champ>

                                <div className="grid grid-cols-2 gap-4">
                                    <Champ id="heure_depart" libelle="Départ" erreur={errors.heure_depart}>
                                        <input id="heure_depart" type="time" className={CLASSE_CHAMP} value={data.heure_depart} onChange={(e) => setData('heure_depart', e.target.value)} />
                                    </Champ>
                                    <Champ id="heure_fin" libelle="Fin" erreur={errors.heure_fin}>
                                        <input id="heure_fin" type="time" className={CLASSE_CHAMP} value={data.heure_fin} onChange={(e) => setData('heure_fin', e.target.value)} />
                                    </Champ>
                                </div>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5">
                            <Bouton type="submit" disabled={processing || data.commandes.length === 0}>
                                {data.mode === 'nouvelle' ? 'Créer la tournée et affecter' : 'Affecter'} ({data.commandes.length})
                            </Bouton>
                            {data.commandes.length > 0 && <span className="text-sm text-slate-600">Poids total : {poidsTotal} kg</span>}
                        </div>
                    </Carte>
                )}
            </form>
        </AuthenticatedLayout>
    );
}