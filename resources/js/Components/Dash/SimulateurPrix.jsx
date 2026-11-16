import Compteur from '@/Components/Dash/Compteur';
import { coefficient, delai } from '@/Components/Dash/outils';
import { ar } from '@/format';
import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const RACCOURCIS = [0.5, 1, 2, 5, 10];

/** Simulateur de prix : le serveur calcule avec le même moteur que l'enregistrement d'une commande. */
export default function SimulateurPrix({ zones, regles, zoneId, onZone, peutCommander }) {
    const [poids, setPoids] = useState('2');
    const [express, setExpress] = useState(false);
    const [urgent, setUrgent] = useState(false);
    const [etat, setEtat] = useState({ statut: 'vide' });

    const valeur = Number(String(poids).replace(',', '.'));
    const valide = Number.isFinite(valeur) && valeur > 0;

    useEffect(() => {
        if (!zoneId || !valide) {
            setEtat({ statut: 'vide' });

            return;
        }

        const controleur = new AbortController();

        const minuteur = setTimeout(() => {
            setEtat((precedent) => ({ ...precedent, statut: 'chargement' }));

            const requete = new URLSearchParams({
                zone_id: zoneId,
                type_livraison: express ? 'EXPRESS' : 'STANDARD',
                priorite: urgent ? 'URGENTE' : 'NORMALE',
            });
            requete.append('poids[]', valeur);

            fetch(route('grille.simulation') + '?' + requete.toString(), {
                headers: { Accept: 'application/json' },
                signal: controleur.signal,
            })
                .then(async (reponse) => {
                    const corps = await reponse.json().catch(() => ({}));

                    if (reponse.ok) {
                        setEtat({ statut: 'ok', devis: corps });
                    } else {
                        const premier = corps.errors ? Object.values(corps.errors).flat()[0] : corps.message;
                        setEtat({ statut: 'erreur', message: premier ?? 'Simulation indisponible.' });
                    }
                })
                .catch(() => {});
        }, 350);

        return () => {
            clearTimeout(minuteur);
            controleur.abort();
        };
    }, [zoneId, valeur, valide, express, urgent]);

    const ajuster = (pas) => setPoids(String(Math.max(0.5, Math.round((valide ? valeur : 1) * 10 + pas * 10) / 10)));

    const zone = zones.find((z) => z.id === zoneId);
    const devis = etat.devis;

    return (
        <div id="simulateur" className="grid scroll-mt-24 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg lg:grid-cols-5">
            {/* Choix */}
            <div className="space-y-6 p-6 sm:p-8 lg:col-span-3">
                <div>
                    <p className="text-sm font-semibold text-slate-900">1. Votre arrondissement</p>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {zones.map((z) => (
                            <button
                                key={z.id}
                                type="button"
                                onClick={() => onZone(z.id)}
                                className={
                                    'rounded-full px-4 py-1.5 text-sm font-medium transition ' +
                                    (zoneId === z.id ? 'bg-blue-800 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200')
                                }
                            >
                                {z.nom}
                            </button>
                        ))}
                    </div>
                </div>

                <div>
                    <p className="text-sm font-semibold text-slate-900">2. Le poids de votre colis</p>
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                        <div className="inline-flex items-center rounded-xl border border-slate-300 bg-white">
                            <button type="button" onClick={() => ajuster(-0.5)} className="h-11 w-11 text-xl text-slate-600 hover:bg-slate-50" aria-label="Diminuer le poids">
                                −
                            </button>
                            <input
                                value={poids}
                                onChange={(e) => setPoids(e.target.value)}
                                inputMode="decimal"
                                className="h-11 w-20 border-0 text-center text-lg font-semibold text-slate-900 focus:ring-0"
                                aria-label="Poids en kilos"
                            />
                            <button type="button" onClick={() => ajuster(0.5)} className="h-11 w-11 text-xl text-slate-600 hover:bg-slate-50" aria-label="Augmenter le poids">
                                +
                            </button>
                        </div>
                        <span className="text-sm text-slate-500">kg</span>

                        <div className="flex flex-wrap gap-1.5">
                            {RACCOURCIS.map((kilos) => (
                                <button
                                    key={kilos}
                                    type="button"
                                    onClick={() => setPoids(String(kilos))}
                                    className={
                                        'rounded-lg px-2.5 py-1 text-xs font-medium transition ' +
                                        (valide && valeur === kilos ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-600 hover:bg-slate-200')
                                    }
                                >
                                    {String(kilos).replace('.', ',')} kg
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                <div>
                    <p className="text-sm font-semibold text-slate-900">3. La rapidité</p>
                    <div className="mt-3 grid gap-3 sm:grid-cols-2">
                        {[
                            { express: false, titre: 'Standard', detail: 'Livré sous ' + delai(regles.delai_standard_heures) },
                            { express: true, titre: 'Express', detail: 'Livré sous ' + delai(regles.delai_express_heures) + ' · ' + coefficient(regles.coef_express) },
                        ].map((option) => (
                            <button
                                key={option.titre}
                                type="button"
                                onClick={() => setExpress(option.express)}
                                className={
                                    'rounded-xl border-2 px-4 py-3 text-left transition ' +
                                    (express === option.express ? 'border-blue-700 bg-blue-50' : 'border-slate-200 hover:border-slate-300')
                                }
                            >
                                <span className="block font-semibold text-slate-900">{option.titre}</span>
                                <span className="block text-xs text-slate-500">{option.detail}</span>
                            </button>
                        ))}
                    </div>

                    <label className="mt-3 flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={urgent}
                            onChange={(e) => setUrgent(e.target.checked)}
                            className="rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                        />
                        Commande urgente ({coefficient(regles.coef_urgente)})
                    </label>
                </div>
            </div>

            {/* Résultat */}
            <div className="relative flex flex-col justify-between overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-700 p-6 text-white sm:p-8 lg:col-span-2">
                <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10" />

                <div className="relative">
                    <p className="text-sm text-blue-200">{zone ? 'Livraison dans le ' + zone.nom : 'Choisissez un arrondissement'}</p>

                    {etat.statut === 'erreur' ? (
                        <p className="mt-4 text-sm text-amber-200">{etat.message}</p>
                    ) : devis ? (
                        <>
                            <p className={'mt-2 text-4xl font-semibold tracking-tight transition sm:text-5xl ' + (etat.statut === 'chargement' ? 'opacity-60' : '')}>
                                <Compteur valeur={devis.montant} format={(n) => ar(Math.round(n))} />
                            </p>

                            <ul className="mt-5 space-y-1.5 text-sm text-blue-100">
                                {devis.lignes.map((ligne, i) => (
                                    <li key={i} className="flex justify-between gap-3">
                                        <span className="min-w-0 truncate">{ligne.libelle}</span>
                                        <span className="shrink-0 font-medium text-white">{ar(ligne.montant)}</span>
                                    </li>
                                ))}
                            </ul>
                        </>
                    ) : (
                        <p className="mt-4 text-sm text-blue-200">
                            {valide ? 'Calcul en cours…' : 'Indiquez un poids supérieur à 0 kg pour voir le prix.'}
                        </p>
                    )}
                </div>

                <div className="relative mt-8">
                    <p className="text-xs text-blue-200">
                        Estimation indicative. Le prix définitif est confirmé par l'agence à l'enregistrement de vos colis.
                    </p>
                    {peutCommander && (
                        <Link
                            href={route('commandes.create')}
                            className="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-blue-900 shadow transition hover:bg-blue-50"
                        >
                            Commander maintenant
                        </Link>
                    )}
                </div>
            </div>
        </div>
    );
}