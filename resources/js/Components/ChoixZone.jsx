import { CLASSE_CHAMP, Champ } from '@/Components/Ui';
import { ar } from '@/format';
import { usePage } from '@inertiajs/react';

/** Choix de la zone : chaque arrondissement affiche son tarif de base, et ses quartiers une fois choisi. */
export default function ChoixZone({ zones, valeur, onChange, erreur }) {
    const role = usePage().props.auth.user.role;
    const lien = role === 'CLIENT' ? route('dashboard') + '#tarifs' : route('grille.index');

    const choisie = zones.find((zone) => String(zone.id) === String(valeur));

    const prix = (zone) => (zone.tarif_base !== undefined && zone.tarif_base !== null ? ' · tarif de base ' + ar(zone.tarif_base) : '');

    return (
        <Champ id="zone_id" libelle="Zone de livraison (arrondissement)" erreur={erreur}>
            <select id="zone_id" className={CLASSE_CHAMP} value={valeur} onChange={(e) => onChange(e.target.value)}>
                <option value="">Choisir un arrondissement</option>
                {zones.map((zone) => (
                    <option key={zone.id} value={zone.id}>
                        {zone.nom}
                        {prix(zone)}
                    </option>
                ))}
            </select>

            {choisie ? (
                <div className="mt-3 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm">
                    <div className="flex items-center justify-between gap-3">
                        <p className="font-medium text-blue-900">{choisie.nom}</p>
                        {choisie.tarif_base !== undefined && choisie.tarif_base !== null && (
                            <p className="font-semibold text-blue-900">{ar(choisie.tarif_base)} de base</p>
                        )}
                    </div>
                    {choisie.description && <p className="mt-1 text-blue-800">{choisie.description}</p>}
                    <p className="mt-2 text-xs text-blue-700">Le prix final dépend aussi du poids de chaque colis et du type de livraison.</p>
                </div>
            ) : (
                <p className="mt-2 text-xs text-slate-500">Choisissez l'arrondissement de livraison pour voir son tarif et ses quartiers.</p>
            )}

            <a href={lien} target="_blank" rel="noreferrer" className="mt-2 inline-block text-xs font-medium text-blue-700 hover:underline">
                Voir tous les tarifs et les quartiers
            </a>
        </Champ>
    );
}