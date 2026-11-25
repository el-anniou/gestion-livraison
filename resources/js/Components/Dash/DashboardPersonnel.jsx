import Anneau from '@/Components/Dash/Anneau';
import Compteur from '@/Components/Dash/Compteur';
import Etincelle from '@/Components/Dash/Etincelle';
import { tempsRelatif } from '@/Components/Dash/outils';
import useHorloge from '@/Components/Dash/useHorloge';
import { Avatar, Carte, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ar } from '@/format';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const PERIODES = [7, 30, 90];

const ETAPES = {
    EN_ATTENTE: { barre: 'bg-amber-400', texte: 'text-amber-700', fond: 'bg-amber-50' },
    CONFIRMEE: { barre: 'bg-sky-500', texte: 'text-sky-700', fond: 'bg-sky-50' },
    EN_PREPARATION: { barre: 'bg-cyan-500', texte: 'text-cyan-700', fond: 'bg-cyan-50' },
    EN_LIVRAISON: { barre: 'bg-purple-500', texte: 'text-purple-700', fond: 'bg-purple-50' },
    LIVREE: { barre: 'bg-green-500', texte: 'text-green-700', fond: 'bg-green-50' },
};

const COULEURS = { bleu: '#1d4ed8', vert: '#16a34a', ambre: '#d97706', rouge: '#dc2626', ardoise: '#64748b' };

const COULEURS_STATUTS = {
    CREE: '#94a3b8',
    PRIS_EN_CHARGE: '#3b82f6',
    EN_TRANSIT: '#6366f1',
    ARRIVE_AGENCE: '#06b6d4',
    EN_LIVRAISON: '#a855f7',
    LIVRE: '#22c55e',
    ECHEC_LIVRAISON: '#ef4444',
    ANNULE: '#cbd5e1',
};

const ALERTE = ['impayees', 'a_valider'];

const ETATS_EQUIPE = {
    en_tournee: { anneau: 'ring-green-500', point: 'bg-green-500', libelle: 'En tournée' },
    disponible: { anneau: 'ring-blue-500', point: 'bg-blue-500', libelle: 'Disponible' },
    indisponible: { anneau: 'ring-amber-400', point: 'bg-amber-400', libelle: 'Indisponible' },
};

const formatKpi = (kpi) => {
    if (kpi.format === 'ariary') return (n) => ar(Math.round(n));
    if (kpi.format === 'pourcentage') return (n) => Math.round(n) + ' %';

    return (n) => Math.round(n).toLocaleString('fr-FR');
};

const minutes = (hhmm) => {
    const [h, m] = hhmm.trim().split(':').map(Number);

    return h * 60 + m;
};

function Variation({ valeur }) {
    if (valeur === null || valeur === undefined) {
        return null;
    }

    const hausse = valeur >= 0;

    return (
        <span
            title="Par rapport à la période précédente"
            className={'inline-flex shrink-0 items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[11px] font-semibold ' + (hausse ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700')}
        >
            {hausse ? '▲' : '▼'} {Math.abs(valeur)} %
        </span>
    );
}

/** Pastille « en direct » : le point vert pulse, l'heure de la dernière mise à jour avance toute seule. */
function Direct({ genereLe, actualisation, onActualiser }) {
    const maintenant = useHorloge(1000);

    return (
        <button
            type="button"
            onClick={onActualiser}
            title="Actualiser maintenant"
            className="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-50"
        >
            <span className="relative flex h-2 w-2">
                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75" />
                <span className="relative inline-flex h-2 w-2 rounded-full bg-green-500" />
            </span>
            {actualisation ? 'Actualisation…' : 'En direct · ' + tempsRelatif(genereLe, maintenant)}
        </button>
    );
}

/** Le circuit d'une commande, de la saisie à la livraison : chaque étape est cliquable. */
function Flux({ etapes }) {
    const total = etapes.reduce((somme, etape) => somme + etape.nombre, 0);

    return (
        <Carte className="p-6">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h3 className="font-semibold text-slate-900">Flux des commandes</h3>
                <span className="text-xs text-slate-500">de la saisie à la livraison</span>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                {etapes.map((etape, i) => {
                    const ton = ETAPES[etape.statut];

                    return (
                        <Link
                            key={etape.statut}
                            href={etape.url}
                            className={'relative rounded-2xl border border-white/70 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md ' + ton.fond}
                        >
                            <p className={'truncate text-xs font-semibold uppercase tracking-wide ' + ton.texte}>{etape.libelle}</p>
                            <p className="mt-1 text-3xl font-semibold text-slate-900">
                                <Compteur valeur={etape.nombre} />
                            </p>
                            <p className="truncate text-xs text-slate-500">{etape.detail}</p>

                            {i < etapes.length - 1 && (
                                <svg
                                    className="absolute -right-3 top-1/2 z-10 hidden h-5 w-5 -translate-y-1/2 text-slate-300 lg:block"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.5"
                                    viewBox="0 0 24 24"
                                >
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            )}
                        </Link>
                    );
                })}
            </div>

            <div className="mt-6 flex h-2.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                {etapes.map((etape) => (
                    <span
                        key={etape.statut}
                        className={ETAPES[etape.statut].barre + ' transition-all'}
                        style={{ width: (total ? (etape.nombre / total) * 100 : 0) + '%' }}
                    />
                ))}
            </div>
        </Carte>
    );
}

/** Jauge du jour : la part des colis déjà traités. */
function Jauge({ jour }) {
    const traites = jour.livres + jour.echecs;
    const pourcent = jour.total ? Math.round((traites / jour.total) * 100) : 0;

    const segments = [
        { cle: 'livres', nombre: jour.livres, couleur: '#22c55e' },
        { cle: 'echecs', nombre: jour.echecs, couleur: '#ef4444' },
        { cle: 'en_livraison', nombre: jour.en_livraison, couleur: '#a855f7' },
        { cle: 'a_venir', nombre: jour.a_venir, couleur: '#cbd5e1' },
    ].filter((segment) => segment.nombre > 0);

    let cumul = 0;

    return (
        <div className="flex flex-col items-center px-2">
            <div className="relative h-40 w-40">
                <svg viewBox="0 0 42 42" className="h-full w-full -rotate-90">
                    <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#f1f5f9" strokeWidth="5" />
                    {jour.total > 0 &&
                        segments.map((segment) => {
                            const part = (segment.nombre / jour.total) * 100;
                            const decalage = -cumul;
                            cumul += part;

                            return (
                                <circle
                                    key={segment.cle}
                                    cx="21"
                                    cy="21"
                                    r="15.9155"
                                    fill="none"
                                    stroke={segment.couleur}
                                    strokeWidth="5"
                                    strokeDasharray={`${part} ${100 - part}`}
                                    strokeDashoffset={decalage}
                                />
                            );
                        })}
                </svg>
                <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                    <span className="text-3xl font-semibold text-slate-900">{pourcent} %</span>
                    <span className="text-xs text-slate-500">traités</span>
                </div>
            </div>

            <ul className="mt-5 grid w-full grid-cols-2 gap-x-4 gap-y-3 text-xs text-slate-600">
                <li className="flex items-center gap-1.5">
                    <span className="h-2 w-2 rounded-full bg-green-500" />
                    {jour.livres} livrés
                </li>
                <li className="flex items-center gap-1.5">
                    <span className="h-2 w-2 rounded-full bg-red-500" />
                    {jour.echecs} échecs
                </li>
                <li className="flex items-center gap-1.5">
                    <span className="h-2 w-2 rounded-full bg-purple-500" />
                    {jour.en_livraison} en route
                </li>
                <li className="flex items-center gap-1.5">
                    <span className="h-2 w-2 rounded-full bg-slate-300" />
                    {jour.a_venir} à venir
                </li>
            </ul>
        </div>
    );
}

const AXE_DEBUT = 6 * 60;
const AXE_FIN = 20 * 60;
const HEURES = [6, 8, 10, 12, 14, 16, 18, 20];

/** Les tournées du jour sur un axe horaire : une barre par tournée, placée sur son créneau et remplie selon sa progression. */
function Chronologie({ tournees }) {
    const maintenant = useHorloge(60000);
    const date = new Date(maintenant);
    const minutesMaintenant = date.getHours() * 60 + date.getMinutes();

    const position = (minute) => Math.min(100, Math.max(0, ((minute - AXE_DEBUT) / (AXE_FIN - AXE_DEBUT)) * 100));

    return (
        <div className="min-w-0">
            <div className="grid grid-cols-[8rem_1fr] gap-4">
                <span />
                <div className="relative mb-1 h-4 text-[10px] text-slate-400">
                    {HEURES.map((heure) => (
                        <span key={heure} className="absolute -translate-x-1/2" style={{ left: position(heure * 60) + '%' }}>
                            {heure} h
                        </span>
                    ))}
                </div>
            </div>

            {tournees.length === 0 ? (
                <p className="py-10 text-center text-sm text-slate-400">Aucune tournée aujourd'hui.</p>
            ) : (
                <div className="max-h-56 space-y-3 overflow-y-auto pr-1">
                    {tournees.map((tournee) => {
                        const [debut, fin] = tournee.creneau.split(/[–-]/).map(minutes);
                        const gauche = position(debut);
                        const largeur = Math.max(6, position(fin) - gauche);

                        const style =
                            tournee.statut === 'EN_COURS'
                                ? 'bg-purple-100 ring-purple-300'
                                : tournee.statut === 'TERMINEE'
                                    ? 'bg-green-100 ring-green-300'
                                    : 'bg-blue-100 ring-blue-300';

                        return (
                            <Link key={tournee.id} href={tournee.lien} className="grid grid-cols-[8rem_1fr] items-center gap-4 rounded-xl px-1 py-1.5 transition hover:bg-slate-50">
                                <span className="truncate text-sm font-medium text-slate-800" title={tournee.livreur}>
                                    {tournee.livreur}
                                </span>

                                <div className="relative h-9">
                                    {HEURES.map((heure) => (
                                        <span key={heure} className="absolute inset-y-0 w-px bg-slate-100" style={{ left: position(heure * 60) + '%' }} />
                                    ))}

                                    <span
                                        className={'absolute inset-y-0.5 flex items-center overflow-hidden rounded-lg ring-1 ring-inset ' + style}
                                        style={{ left: gauche + '%', width: largeur + '%' }}
                                        title={tournee.reference + ' · ' + tournee.creneau}
                                    >
                                        <span className="absolute inset-y-0 left-0 bg-green-500/70 transition-all" style={{ width: tournee.progression + '%' }} />
                                        <span className="relative truncate px-2 text-[11px] font-semibold text-slate-800">
                                            {tournee.livres + tournee.echecs}/{tournee.total}
                                        </span>
                                    </span>
                                </div>
                            </Link>
                        );
                    })}
                </div>
            )}

            {tournees.length > 0 && minutesMaintenant >= AXE_DEBUT && minutesMaintenant <= AXE_FIN && (
                <div className="grid grid-cols-[8rem_1fr] gap-4" aria-hidden="true">
                    <span />
                    <div className="relative h-3">
                        <span className="absolute -translate-x-1/2 text-[10px] font-semibold text-red-500" style={{ left: position(minutesMaintenant) + '%' }}>
                            ▲ maintenant
                        </span>
                    </div>
                </div>
            )}
        </div>
    );
}

/** Priorités : seulement ce qui demande une action. */
function Priorites({ lignes }) {
    return (
        <Carte className="flex min-h-[22rem] min-w-0 flex-col">
            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                <h3 className="font-semibold text-slate-900">Priorités</h3>
                {lignes.length > 0 && <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{lignes.length}</span>}
            </div>

            {lignes.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center px-6 text-center">
                    <span className="flex h-12 w-12 items-center justify-center rounded-full bg-green-100 text-green-700">
                        <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <p className="mt-3 font-medium text-slate-900">Tout est à jour</p>
                    <p className="mt-1 text-sm text-slate-500">Rien ne demande votre attention.</p>
                </div>
            ) : (
                <ul className="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto">
                    {lignes.map((ligne) => (
                        <li key={ligne.cle}>
                            <Link href={ligne.url} className="flex items-center gap-4 px-6 py-4 transition hover:bg-slate-50">
                                <span
                                    className={
                                        'flex h-9 min-w-[2.25rem] shrink-0 items-center justify-center rounded-lg px-2 text-sm font-semibold ' +
                                        (ligne.ton === 'rouge' ? 'bg-red-100 text-red-700' : ligne.ton === 'ambre' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800')
                                    }
                                >
                                    <Compteur valeur={ligne.nombre} duree={500} />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-sm font-medium text-slate-900">{ligne.libelle}</span>
                                    {ligne.detail && <span className="block truncate text-xs text-slate-500">{ligne.detail}</span>}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </Carte>
    );
}

/** Trois lignes : le total de la période, sa tendance, sa courbe. */
function Tendances({ kpis, taux }) {
    const lignes = kpis.filter((kpi) => kpi.serie);

    return (
        <Carte className="min-w-0">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                <h3 className="font-semibold text-slate-900">Tendances</h3>
                {taux && taux.valeur !== null && (
                    <span className="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Réussite des livraisons {taux.valeur} %</span>
                )}
            </div>

            <ul className="divide-y divide-slate-100">
                {lignes.map((kpi) => (
                    <li key={kpi.cle}>
                        <Link href={kpi.lien} className="flex items-center gap-5 px-6 py-5 transition hover:bg-slate-50">
                            <span className="w-36 shrink-0">
                                <span className="block text-xs text-slate-500">{kpi.libelle}</span>
                                <span className="block truncate text-xl font-semibold text-slate-900">
                                    <Compteur valeur={kpi.valeur} format={formatKpi(kpi)} />
                                </span>
                            </span>
                            <span className="min-w-0 flex-1">
                                <Etincelle valeurs={kpi.serie} couleur={COULEURS[kpi.ton]} className="h-10 w-full" />
                            </span>
                            <Variation valeur={kpi.variation} />
                        </Link>
                    </li>
                ))}
            </ul>
        </Carte>
    );
}

function Equipe({ equipe }) {
    return (
        <Carte className="min-w-0">
            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                <h3 className="font-semibold text-slate-900">Équipe de livraison</h3>
                <Link href={route('gestion.livreurs.index')} className="text-xs font-medium text-blue-700 hover:underline">
                    Voir tout
                </Link>
            </div>

            <div className="p-6">
                <div className="grid grid-cols-3 gap-3 text-center">
                    {[
                        ['en_tournee', equipe.en_tournee, 'en tournée'],
                        ['disponible', equipe.disponibles, 'disponibles'],
                        ['indisponible', equipe.indisponibles, 'indisponibles'],
                    ].map(([etat, nombre, libelle]) => (
                        <div key={etat} className="rounded-2xl border border-slate-100 bg-slate-50/80 px-3 py-4">
                            <p className="text-xl font-semibold text-slate-900">{nombre}</p>
                            <p className="text-[11px] text-slate-500">{libelle}</p>
                        </div>
                    ))}
                </div>

                {equipe.membres.length === 0 ? (
                    <p className="mt-4 text-center text-sm text-slate-400">Aucun livreur en service.</p>
                ) : (
                    <div className="mt-6 flex flex-wrap gap-3">
                        {equipe.membres.map((membre) => {
                            const etat = ETATS_EQUIPE[membre.etat];

                            return (
                                <span
                                    key={membre.id}
                                    title={`${membre.prenom} ${membre.nom} · ${etat.libelle}${membre.tournee ? ' (' + membre.tournee + ')' : ''}`}
                                    className="relative"
                                >
                                    <Avatar prenom={membre.prenom} nom={membre.nom} className={'h-10 w-10 ring-2 ring-offset-2 ' + etat.anneau} />
                                    <span className={'absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white ' + etat.point} />
                                </span>
                            );
                        })}
                    </div>
                )}
            </div>
        </Carte>
    );
}

/** Le fil d'activité : un panneau qui glisse depuis la droite, ouvert à la demande. */
function PanneauActivite({ ouvert, onFermer, evenements }) {
    const maintenant = useHorloge(30000);
    const COULEUR_TYPE = { colis: 'bg-blue-500', commande: 'bg-sky-400', paiement: 'bg-amber-500' };

    useEffect(() => {
        if (!ouvert) {
            return;
        }

        const echap = (e) => e.key === 'Escape' && onFermer();
        document.addEventListener('keydown', echap);

        return () => document.removeEventListener('keydown', echap);
    }, [ouvert]);

    if (!ouvert) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Activité récente">
            <div className="absolute inset-0 bg-slate-900/50" onClick={onFermer} />

            <aside className="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h3 className="font-semibold text-slate-900">Activité récente</h3>
                        <p className="flex items-center gap-1.5 text-xs text-slate-500">
                            <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-green-500" />
                            en direct
                        </p>
                    </div>
                    <button type="button" onClick={onFermer} aria-label="Fermer" className="rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <svg className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                            <path strokeLinecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                {evenements.length === 0 ? (
                    <p className="px-5 py-10 text-center text-sm text-slate-400">Aucune activité pour le moment.</p>
                ) : (
                    <ul className="flex-1 divide-y divide-slate-100 overflow-y-auto">
                        {evenements.map((e, i) => (
                            <li key={i}>
                                <Link href={e.lien} className="flex items-start gap-3 px-5 py-3 hover:bg-slate-50">
                                    <span className={'mt-1.5 h-2 w-2 shrink-0 rounded-full ' + COULEUR_TYPE[e.type]} />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-sm font-medium text-slate-900">{e.texte}</span>
                                        <span className="block truncate text-xs text-slate-500">{e.detail}</span>
                                    </span>
                                    <span className="shrink-0 text-xs text-slate-400">{tempsRelatif(e.quand, maintenant)}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </aside>
        </div>
    );
}

export default function DashboardPersonnel({ afaire = [], apercu = [], tableau, operations }) {
    const user = usePage().props.auth.user;
    const maintenant = useHorloge(60000);

    const [actualisation, setActualisation] = useState(false);
    const [activiteOuverte, setActiviteOuverte] = useState(false);

    const recharger = () =>
        router.reload({
            only: ['afaire', 'apercu', 'tableau', 'operations'],
            preserveScroll: true,
            preserveState: true,
            onStart: () => setActualisation(true),
            onFinish: () => setActualisation(false),
        });

    // Rafraîchissement automatique toutes les 30 secondes, en pause quand l'onglet est caché
    useEffect(() => {
        const minuteur = setInterval(() => {
            if (document.visibilityState === 'visible') {
                recharger();
            }
        }, 30000);

        return () => clearInterval(minuteur);
    }, []);

    const changerPeriode = (jours) =>
        router.get(route('dashboard'), { periode: jours }, { only: ['tableau', 'operations'], preserveState: true, preserveScroll: true, replace: true });

    const kpis = tableau.kpis;
    const taux = kpis.find((kpi) => kpi.cle === 'taux');
    const echecs = kpis.find((kpi) => kpi.cle === 'echecs');

    // Priorités : seulement ce qui demande une action
    const lignes = [
        ...(echecs && echecs.valeur > 0
            ? [{ cle: 'echecs', libelle: 'Colis en échec à réaffecter', detail: 'Livraison non aboutie', nombre: echecs.valeur, url: echecs.lien, ton: 'rouge' }]
            : []),
        ...afaire
            .filter((carte) => carte.nombre > 0)
            .map((carte) => ({
                cle: carte.cle,
                libelle: carte.libelle,
                detail: carte.detail,
                nombre: carte.nombre,
                url: carte.url,
                ton: ALERTE.includes(carte.cle) ? 'ambre' : 'bleu',
            })),
    ];

    const recentes = tableau.activite.filter((e) => maintenant - new Date(e.quand).getTime() < 3600000).length;

    const segments = tableau.statuts_colis.map((s) => ({ ...s, couleur: COULEURS_STATUTS[s.statut] ?? '#94a3b8' }));
    const maxZones = Math.max(1, ...tableau.zones.map((zone) => zone.commandes));

    const date = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre={'Bonjour ' + user.prenom}
                    description={date.charAt(0).toUpperCase() + date.slice(1)}
                    actions={
                        <>
                            <div className="inline-flex rounded-lg bg-slate-100 p-1" role="group" aria-label="Période">
                                {PERIODES.map((jours) => (
                                    <button
                                        key={jours}
                                        type="button"
                                        onClick={() => changerPeriode(jours)}
                                        className={
                                            'rounded-md px-3 py-1 text-sm font-medium transition ' +
                                            (tableau.periode === jours ? 'bg-white text-blue-800 shadow-sm' : 'text-slate-600 hover:text-slate-900')
                                        }
                                    >
                                        {jours} jours
                                    </button>
                                ))}
                            </div>

                            <button
                                type="button"
                                onClick={() => setActiviteOuverte(true)}
                                className="relative inline-flex items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-sm font-medium text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50"
                            >
                                Activité
                                {recentes > 0 && (
                                    <span className="rounded-full bg-blue-700 px-1.5 text-[11px] font-semibold text-white" title="Événements de la dernière heure">
                                        {recentes}
                                    </span>
                                )}
                            </button>

                            <Direct genereLe={tableau.genere_le} actualisation={actualisation} onActualiser={recharger} />
                        </>
                    }
                />
            }
        >
            <Head title="Tableau de bord" />

            <div className="space-y-8">
                <Flux etapes={operations.pipeline} />

                <div className="grid gap-8 lg:grid-cols-3">
                    <Carte className="min-w-0 p-6 lg:col-span-2">
                        <div className="mb-6 flex flex-wrap items-baseline justify-between gap-3">
                            <h3 className="font-semibold text-slate-900">Aujourd'hui</h3>
                            <span className="text-xs text-slate-500">
                                {operations.aujourdhui.tournees} tournée{operations.aujourdhui.tournees > 1 ? 's' : ''} · {operations.aujourdhui.total} colis
                            </span>
                        </div>

                        <div className="grid items-center gap-8 md:grid-cols-[12rem_1fr]">
                            <Jauge jour={operations.aujourdhui} />
                            <Chronologie tournees={tableau.tournees} />
                        </div>
                    </Carte>

                    <Priorites lignes={lignes} />
                </div>

                <div className="grid gap-8 lg:grid-cols-3">
                    <div className="min-w-0 lg:col-span-2">
                        <Tendances kpis={kpis} taux={taux} />
                    </div>
                    <Equipe equipe={operations.equipe} />
                </div>

                <details className="group rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <summary className="flex cursor-pointer select-none items-center justify-between px-6 py-5 text-sm font-semibold text-slate-800 transition hover:bg-slate-50/70">
                        Plus de statistiques
                        <svg className="h-4 w-4 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>

                    <div className="grid gap-10 border-t border-slate-100 p-6 lg:grid-cols-2">
                        <div>
                            <h4 className="mb-5 text-sm font-semibold text-slate-900">Colis reçus, par statut</h4>
                            <Anneau segments={segments} />
                        </div>

                        <div>
                            <h4 className="mb-5 text-sm font-semibold text-slate-900">Zones les plus demandées</h4>

                            {tableau.zones.length === 0 ? (
                                <p className="py-6 text-center text-sm text-slate-400">Aucune commande sur la période.</p>
                            ) : (
                                <ul className="space-y-5">
                                    {tableau.zones.map((zone) => (
                                        <li key={zone.nom}>
                                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                                <span className="truncate font-medium text-slate-800">{zone.nom}</span>
                                                <span className="shrink-0 text-slate-500">
                                                    <strong className="text-slate-900">{zone.commandes}</strong>
                                                    {zone.montant !== null && ' · ' + ar(zone.montant)}
                                                </span>
                                            </div>
                                            <div className="mt-2.5 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                                <div
                                                    className="h-full rounded-full bg-gradient-to-r from-blue-700 to-blue-500 transition-all"
                                                    style={{ width: (zone.commandes / maxZones) * 100 + '%' }}
                                                />
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>
                </details>

                {/* Paramétrage : administrateur seulement */}
                {apercu.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-sm font-medium text-slate-500">Paramétrage</span>
                        {apercu.map((element) => (
                            <Link
                                key={element.cle}
                                href={element.url}
                                title={element.detail}
                                className="rounded-full bg-white px-3 py-1.5 text-sm text-slate-700 ring-1 ring-slate-200 transition hover:bg-blue-50 hover:ring-blue-200"
                            >
                                <strong className="text-slate-900">{element.nombre}</strong> {element.libelle.toLowerCase()}
                            </Link>
                        ))}
                    </div>
                )}
            </div>

            <PanneauActivite ouvert={activiteOuverte} onFermer={() => setActiviteOuverte(false)} evenements={tableau.activite} />
        </AuthenticatedLayout>
    );
}