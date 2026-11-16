import { ar } from '@/format';
import { useEffect, useState } from 'react';

/** Estimation du prix en direct : le serveur calcule avec le même moteur que l'enregistrement. */
export default function EstimationPrix({ zoneId, type, priorite, poids }) {
    const [etat, setEtat] = useState({ statut: 'vide' });

    // Seuls les colis dont le poids est renseigné et positif sont estimés
    const valides = poids
        .map((p) => Number(String(p).replace(',', '.')))
        .filter((p) => Number.isFinite(p) && p > 0);

    const cle = JSON.stringify([zoneId, type, priorite, valides]);

    useEffect(() => {
        if (!zoneId || valides.length === 0) {
            setEtat({ statut: 'vide' });
            return;
        }

        const controleur = new AbortController();

        // Petite attente : on n'interroge pas le serveur à chaque frappe
        const minuteur = setTimeout(() => {
            setEtat((precedent) => ({ ...precedent, statut: 'chargement' }));

            const requete = new URLSearchParams({ zone_id: zoneId, type_livraison: type, priorite });
            valides.forEach((p) => requete.append('poids[]', p));

            fetch(route('commandes.estimation') + '?' + requete.toString(), {
                headers: { Accept: 'application/json' },
                signal: controleur.signal,
            })
                .then(async (reponse) => {
                    const corps = await reponse.json().catch(() => ({}));

                    if (reponse.ok) {
                        setEtat({ statut: 'ok', devis: corps });
                    } else {
                        const premier = corps.errors ? Object.values(corps.errors).flat()[0] : corps.message;
                        setEtat({ statut: 'erreur', message: premier ?? 'Estimation indisponible.' });
                    }
                })
                .catch(() => {});
        }, 400);

        return () => {
            clearTimeout(minuteur);
            controleur.abort();
        };
    }, [cle]);

    return (
        <div className="rounded-lg bg-white p-6 shadow-sm">
            <h3 className="mb-3 text-lg font-semibold text-gray-800">Estimation du prix</h3>

            {etat.statut === 'vide' && (
                <p className="text-sm text-gray-500">
                    Choisissez une zone et indiquez le poids d'au moins un colis pour voir l'estimation.
                </p>
            )}

            {etat.statut === 'erreur' && <p className="text-sm text-red-700">{etat.message}</p>}

            {(etat.statut === 'ok' || (etat.statut === 'chargement' && etat.devis)) && (
                <div className={etat.statut === 'chargement' ? 'opacity-60' : ''}>
                    <table className="min-w-full text-sm">
                        <tbody className="divide-y divide-gray-100">
                            {etat.devis.lignes.map((ligne, i) => (
                                <tr key={i}>
                                    <td className="py-2 text-gray-700">{ligne.libelle}</td>
                                    <td className="py-2 text-right text-gray-900">{ar(ligne.montant)}</td>
                                </tr>
                            ))}
                            <tr>
                                <td className="py-2 font-semibold text-gray-900">Total estimé</td>
                                <td className="py-2 text-right text-lg font-semibold text-gray-900">{ar(etat.devis.montant)}</td>
                            </tr>
                        </tbody>
                    </table>

                    {valides.length < poids.length && (
                        <p className="mt-2 text-xs text-gray-500">
                            Estimation sur {valides.length} colis (poids renseigné) sur {poids.length}.
                        </p>
                    )}
                </div>
            )}

            {etat.statut === 'chargement' && !etat.devis && <p className="text-sm text-gray-500">Calcul en cours…</p>}
        </div>
    );
}