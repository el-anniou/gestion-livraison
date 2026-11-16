import usePosition from '@/Components/Livreur/usePosition';
import { CLASSE_CHAMP, Champ } from '@/Components/Ui';
import { useForm } from '@inertiajs/react';

/** Bouton « Joindre ma position » avec son état : facultatif, jamais bloquant. */
function BoutonPosition({ etat, demander, retirer }) {
    if (etat.statut === 'ok') {
        return (
            <div className="flex items-center justify-between rounded-xl bg-green-50 px-4 py-3 text-sm text-green-800">
                <span>Position jointe (précision d'environ {etat.precision} m)</span>
                <button type="button" onClick={retirer} className="font-medium underline">
                    Retirer
                </button>
            </div>
        );
    }

    return (
        <div>
            <button
                type="button"
                onClick={demander}
                disabled={etat.statut === 'recherche'}
                className="flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-60"
            >
                <svg className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
                    <circle cx="12" cy="10.5" r="2.3" />
                </svg>
                {etat.statut === 'recherche' ? 'Recherche de la position…' : 'Joindre ma position (facultatif)'}
            </button>

            {etat.statut === 'refuse' && (
                <p className="mt-2 text-xs text-amber-700">Position non disponible : autorisez la localisation, ou continuez sans elle.</p>
            )}
            {etat.statut === 'indisponible' && <p className="mt-2 text-xs text-amber-700">Ce navigateur ne permet pas la localisation.</p>}
        </div>
    );
}

/** Message d'erreur général (colis déjà traité, tournée non démarrée…) renvoyé par le serveur. */
function ErreurGenerale({ errors }) {
    const message = errors.colis ?? errors.tournee;

    return message ? <div className="rounded-xl bg-red-50 p-3 text-sm text-red-800">{message}</div> : null;
}

export function FormLivraison({ tournee, colis, onTermine }) {
    const { data, setData, post, processing, errors } = useForm({
        nom_receptionnaire: '',
        commentaire: '',
        latitude: null,
        longitude: null,
    });

    const [position, demander, retirer] = usePosition((latitude, longitude) => {
        setData('latitude', latitude);
        setData('longitude', longitude);
    });

    const envoyer = (e) => {
        e.preventDefault();
        post(route('livreur.tournees.colis.livrer', [tournee.id, colis.id]), { preserveScroll: true, onSuccess: onTermine });
    };

    return (
        <form onSubmit={envoyer} className="space-y-5">
            <p className="text-sm text-slate-600">
                {colis.reference} · {colis.client}
            </p>

            <ErreurGenerale errors={errors} />

            <Champ id="nom_receptionnaire" libelle="Nom de la personne qui a reçu le colis" erreur={errors.nom_receptionnaire}>
                <input
                    id="nom_receptionnaire"
                    className={CLASSE_CHAMP + ' h-12 text-base'}
                    value={data.nom_receptionnaire}
                    onChange={(e) => setData('nom_receptionnaire', e.target.value)}
                    autoComplete="off"
                    autoFocus
                />
                <button
                    type="button"
                    onClick={() => setData('nom_receptionnaire', colis.client)}
                    className="mt-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200"
                >
                    Le client lui-même
                </button>
            </Champ>

            <Champ id="commentaire" libelle="Commentaire (facultatif)" erreur={errors.commentaire}>
                <textarea
                    id="commentaire"
                    rows="2"
                    className={CLASSE_CHAMP}
                    value={data.commentaire}
                    onChange={(e) => setData('commentaire', e.target.value)}
                />
            </Champ>

            <BoutonPosition etat={position} demander={demander} retirer={retirer} />

            <button
                type="submit"
                disabled={processing}
                className="h-14 w-full rounded-xl bg-green-700 text-base font-semibold text-white shadow hover:bg-green-600 disabled:opacity-60"
            >
                {processing ? 'Enregistrement…' : 'Confirmer la livraison'}
            </button>
        </form>
    );
}

export function FormEchec({ tournee, colis, motifs, onTermine }) {
    const { data, setData, post, processing, errors } = useForm({
        motif_echec: '',
        commentaire: '',
        latitude: null,
        longitude: null,
    });

    const [position, demander, retirer] = usePosition((latitude, longitude) => {
        setData('latitude', latitude);
        setData('longitude', longitude);
    });

    const envoyer = (e) => {
        e.preventDefault();
        post(route('livreur.tournees.colis.echec', [tournee.id, colis.id]), { preserveScroll: true, onSuccess: onTermine });
    };

    return (
        <form onSubmit={envoyer} className="space-y-5">
            <p className="text-sm text-slate-600">
                {colis.reference} · {colis.client}
            </p>

            <ErreurGenerale errors={errors} />

            <fieldset>
                <legend className="text-sm font-medium text-slate-700">Pourquoi la livraison n'a-t-elle pas pu avoir lieu ?</legend>

                <div className="mt-2 space-y-2">
                    {Object.entries(motifs).map(([valeur, libelle]) => (
                        <label
                            key={valeur}
                            className={
                                'flex min-h-[3rem] cursor-pointer items-center gap-3 rounded-xl border-2 px-4 py-2 text-sm transition ' +
                                (data.motif_echec === valeur ? 'border-red-600 bg-red-50 font-medium text-red-900' : 'border-slate-200 text-slate-800 hover:border-slate-300')
                            }
                        >
                            <input
                                type="radio"
                                name="motif_echec"
                                value={valeur}
                                checked={data.motif_echec === valeur}
                                onChange={() => setData('motif_echec', valeur)}
                                className="h-4 w-4 border-slate-300 text-red-600 focus:ring-red-500"
                            />
                            {libelle}
                        </label>
                    ))}
                </div>

                {errors.motif_echec && <p className="mt-2 text-sm text-red-600">{errors.motif_echec}</p>}
            </fieldset>

            <Champ id="commentaire_echec" libelle="Commentaire (facultatif)" erreur={errors.commentaire}>
                <textarea
                    id="commentaire_echec"
                    rows="2"
                    className={CLASSE_CHAMP}
                    value={data.commentaire}
                    onChange={(e) => setData('commentaire', e.target.value)}
                />
            </Champ>

            <BoutonPosition etat={position} demander={demander} retirer={retirer} />

            <button
                type="submit"
                disabled={processing}
                className="h-14 w-full rounded-xl bg-red-700 text-base font-semibold text-white shadow hover:bg-red-600 disabled:opacity-60"
            >
                {processing ? 'Enregistrement…' : "Signaler l'échec de livraison"}
            </button>
        </form>
    );
}