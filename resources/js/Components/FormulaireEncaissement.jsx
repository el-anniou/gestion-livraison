import Checkbox from '@/Components/Checkbox';
import { Bouton, CLASSE_CHAMP, Champ } from '@/Components/Ui';
import { ar } from '@/format';
import { useForm } from '@inertiajs/react';

// Seuls ces modes peuvent être annoncés puis vérifiés (règle appliquée aussi par le serveur)
const MODES_A_VERIFIER = ['MOBILE_MONEY', 'CARTE'];

/**
 * Enregistrement du paiement d'une commande : montant prérempli (exactement le montant dû, RM07) et mode de paiement.
 * `personnel` : le personnel peut en plus annoncer un paiement à vérifier. Le livreur encaisse toujours sur le moment.
 */
export default function FormulaireEncaissement({ commande, modes, action, personnel = false }) {
    const { data, setData, post, processing, errors } = useForm({
        montant: commande.montant,
        // À l'agence : espèces par défaut ; à la livraison : « réglé à la livraison »
        mode_paiement: personnel ? 'ESPECES' : 'PAIEMENT_LIVRAISON',
        ...(personnel ? { a_verifier: false } : {}),
    });

    const changerMode = (mode) => {
        setData({
            ...data,
            mode_paiement: mode,
            // Une option devenue impossible est décochée : le serveur la refuserait
            ...(personnel ? { a_verifier: MODES_A_VERIFIER.includes(mode) ? data.a_verifier : false } : {}),
        });
    };

    const envoyer = (e) => {
        e.preventDefault();
        post(action, { preserveScroll: true });
    };

    return (
        <form onSubmit={envoyer} className="mt-4 space-y-4 rounded-xl border border-green-200 bg-green-50 p-4">
            {errors.commande && <div className="rounded-lg bg-red-100 p-3 text-sm text-red-800">{errors.commande}</div>}

            <div className="grid gap-4 sm:grid-cols-2">
                <Champ id={`montant_${commande.id}`} libelle={`Montant encaissé (dû : ${ar(commande.montant)})`} erreur={errors.montant}>
                    <input
                        id={`montant_${commande.id}`}
                        type="number"
                        min="1"
                        step="1"
                        className={CLASSE_CHAMP}
                        value={data.montant}
                        onChange={(e) => setData('montant', e.target.value)}
                    />
                </Champ>

                <Champ id={`mode_${commande.id}`} libelle="Mode de paiement" erreur={errors.mode_paiement}>
                    <select
                        id={`mode_${commande.id}`}
                        className={CLASSE_CHAMP}
                        value={data.mode_paiement}
                        onChange={(e) => changerMode(e.target.value)}
                    >
                        {Object.entries(modes).map(([valeur, libelle]) => (
                            <option key={valeur} value={valeur}>
                                {libelle}
                            </option>
                        ))}
                    </select>
                </Champ>
            </div>

            {personnel && MODES_A_VERIFIER.includes(data.mode_paiement) && (
                <div>
                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <Checkbox checked={data.a_verifier} onChange={(e) => setData('a_verifier', e.target.checked)} />
                        Paiement annoncé, à vérifier (il restera « en attente » jusqu'à sa validation)
                    </label>
                    {errors.a_verifier && <p className="mt-1 text-sm text-red-600">{errors.a_verifier}</p>}
                </div>
            )}

            <Bouton type="submit" disabled={processing} className="bg-green-700 hover:bg-green-600">
                Enregistrer le paiement
            </Bouton>
        </form>
    );
}