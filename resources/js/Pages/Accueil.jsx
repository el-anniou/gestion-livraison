import { delai } from '@/Components/Dash/outils';
import Marque, { IconeColis } from '@/Components/Marque';
import { useCompteur, useVu } from '@/Hooks/useApparition';
import { ar } from '@/format';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/* ------------------------------------------------------------------ */
/* Données de présentation                                             */
/* ------------------------------------------------------------------ */

// Quartiers réels d'Antananarivo, affichés tour à tour dans le titre
const QUARTIERS = ['Analakely', 'Isoraka', 'Ivandry', 'Ankorondrano', 'Ambohijatovo', 'Andohalo'];

// Les cinq étapes réelles d'une commande dans l'application
const ETAPES_SUIVI = [
    { libelle: 'Commande enregistrée', detail: "Votre demande est reçue par l'agence." },
    { libelle: 'Commande confirmée', detail: "L'agence a pris vos colis en charge et confirmé le prix." },
    { libelle: 'En préparation', detail: "Vos colis sont à l'agence, prêts à partir." },
    { libelle: 'En livraison', detail: 'Un livreur est en route vers votre adresse.' },
    { libelle: 'Livrée', detail: 'Vos colis sont remis. Le paiement est enregistré.' },
];

const PROFILS = [
    {
        cle: 'client',
        titre: 'Client',
        icone: 'user',
        accroche: "Commandez et suivez vos colis, sans avoir à appeler l'agence.",
        points: [
            'Consultez les tarifs de chaque zone et simulez votre prix avant de commander.',
            'Passez votre commande en indiquant simplement la destination.',
            'Suivez chaque colis étape par étape, depuis votre espace.',
            'Retrouvez vos paiements et vos commandes passées.',
        ],
        bouton: 'Créer mon compte',
        lien: 'inscription',
    },
    {
        cle: 'agence',
        titre: 'Agence',
        icone: 'agence',
        accroche: 'Pilotez toute la chaîne depuis un tableau de bord qui se met à jour seul.',
        points: [
            'Enregistrez les commandes et les colis, puis confirmez en un clic.',
            "Affectez des commandes entières à une tournée, avec contrôle des créneaux et des livreurs.",
            'Encaissez, validez les paiements mobile money et carte, annulez avec motif.',
            "Visualisez le flux des commandes, la journée en cours et l'équipe de livraison.",
        ],
        bouton: 'Se connecter',
        lien: 'login',
    },
    {
        cle: 'livreur',
        titre: 'Livreur',
        icone: 'livreur',
        accroche: 'Une application pensée pour le téléphone, utilisable en tournée.',
        points: [
            'Démarrez votre tournée et retrouvez tous vos colis dans l’ordre.',
            'Ouvrez l’itinéraire ou appelez le client en un geste.',
            'Confirmez une livraison ou signalez un échec avec son motif.',
            'Encaissez à la livraison ; position GPS facultative.',
        ],
        bouton: 'Se connecter',
        lien: 'login',
    },
];

// Les images des trois profils : mettez vos fichiers dans public/images/accueil/ et ajustez ces chemins si besoin.
// Sans fichier, le bloc garde son fond bleu et son icône.
const IMAGES_PROFILS = {
    client: { fichier: '/images/accueil/profil-client.jpg', alt: 'Un client qui suit sa commande' },
    agence: { fichier: '/images/accueil/profil-agent.jpg', alt: "Un agent de l'agence devant son ordinateur" },
    livreur: { fichier: '/images/accueil/profil-livreur.jpg', alt: 'Un livreur à moto avec un colis' },
};

const QUESTIONS = [
    {
        q: 'Comment créer mon compte ?',
        r: "Cliquez sur « Créer un compte », puis renseignez votre nom, votre adresse e-mail, votre téléphone, votre adresse et un mot de passe. Le compte est actif immédiatement : vous pouvez commander tout de suite.",
    },
    {
        q: 'Comment le prix est-il calculé ?',
        r: "Le prix dépend de la zone de livraison (un tarif de base compté une fois par commande) et du poids de chaque colis. Une livraison express ou une commande urgente est majorée. Depuis votre espace, un simulateur affiche le prix avant que vous commandiez.",
    },
    {
        q: 'Quand et comment payer ?',
        r: "Vous payez à l'agence ou à la livraison, en espèces, par mobile money ou par carte. Une commande donne lieu à un seul paiement, du montant exact.",
    },
    {
        q: "Que se passe-t-il si la livraison n'aboutit pas ?",
        r: "Le livreur signale l'échec avec son motif (par exemple, client absent). L'agence le voit tout de suite et peut réaffecter le colis à une nouvelle tournée.",
    },
    {
        q: 'Je suis agent ou livreur : comment me connecter ?',
        r: "Votre compte est créé par l'agence. Utilisez « Se connecter » avec l'adresse e-mail et le mot de passe qui vous ont été remis.",
    },
];

/* ------------------------------------------------------------------ */
/* Icônes                                                              */
/* ------------------------------------------------------------------ */

const TRAIT = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.7, strokeLinecap: 'round', strokeLinejoin: 'round' };

const TRACES = {
    suivi: (
        <>
            <path d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
            <circle cx="12" cy="10.5" r="2.3" />
        </>
    ),
    tarif: (
        <>
            <path d="M3 12.5V4h8.5l9 9a1.5 1.5 0 0 1 0 2.1l-6.4 6.4a1.5 1.5 0 0 1-2.1 0L3 12.5Z" />
            <circle cx="7.5" cy="8.5" r="1.2" />
        </>
    ),
    paiement: (
        <>
            <rect x="2.5" y="5" width="19" height="14" rx="2" />
            <path d="M2.5 10h19M6 15h4" />
        </>
    ),
    mobile: (
        <>
            <rect x="7" y="2.5" width="10" height="19" rx="2.5" />
            <path d="M11 18.5h2" />
        </>
    ),
    user: (
        <>
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
        </>
    ),
    agence: (
        <>
            <rect x="5" y="3" width="14" height="18" rx="2" />
            <path d="M9 8h6M9 12h6M9 16h4" />
        </>
    ),
    livreur: (
        <>
            <path d="M3 7h11v9H3z" />
            <path d="M14 10h4l3 3v3h-7" />
            <circle cx="7" cy="17.5" r="1.8" />
            <circle cx="17" cy="17.5" r="1.8" />
        </>
    ),
    check: <path d="m5 12 4 4L19 6" />,
    fleche: <path d="M5 12h14m-6-6 6 6-6 6" />,
    chevron: <path d="m6 9 6 6 6-6" />,
    pause: <path d="M9 5v14M15 5v14" />,
    lecture: <path d="M8 5v14l11-7z" />,
    rejouer: <path d="M4 12a8 8 0 1 0 3-6.2M4 4v4h4" />,
};

function Ico({ nom, className = 'h-5 w-5' }) {
    return (
        <svg viewBox="0 0 24 24" className={className} aria-hidden="true" {...TRAIT}>
            {TRACES[nom]}
        </svg>
    );
}

/* ------------------------------------------------------------------ */
/* Briques d'animation                                                 */
/* ------------------------------------------------------------------ */

/** Fait glisser son contenu vers le haut quand il entre dans l'écran. */
function Apparition({ children, delai: attente = 0, className = '' }) {
    const [ref, vu] = useVu(0.15);

    return (
        <div
            ref={ref}
            style={{ transitionDelay: attente + 'ms' }}
            className={
                'transition duration-700 ease-out motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none ' +
                (vu ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0') +
                ' ' +
                className
            }
        >
            {children}
        </div>
    );
}

/** Une carte avec un halo qui suit la souris. */
function CarteHalo({ children, className = '' }) {
    const suivre = (e) => {
        const cadre = e.currentTarget.getBoundingClientRect();

        e.currentTarget.style.setProperty('--x', e.clientX - cadre.left + 'px');
        e.currentTarget.style.setProperty('--y', e.clientY - cadre.top + 'px');
    };

    return (
        <div
            onMouseMove={suivre}
            className={
                'group relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-blue-900/10 ' +
                className
            }
        >
            <div
                className="pointer-events-none absolute inset-0 opacity-0 transition duration-300 group-hover:opacity-100"
                style={{ background: 'radial-gradient(340px circle at var(--x, 50%) var(--y, 50%), rgba(37,99,235,0.10), transparent 70%)' }}
            />
            <div className="relative">{children}</div>
        </div>
    );
}

/** Le bloc à droite d'un profil : l'image de IMAGES_PROFILS, ou à défaut le fond bleu et l'icône. */
function ImageProfil({ cle, icone }) {
    const [absente, setAbsente] = useState(false);
    const image = IMAGES_PROFILS[cle];

    return (
        <div className="relative hidden aspect-square items-center justify-center overflow-hidden rounded-3xl bg-gradient-to-br from-blue-800 via-blue-700 to-sky-500 lg:flex">
            {image && !absente ? (
                <img
                    src={image.fichier}
                    alt={image.alt}
                    loading="lazy"
                    onError={() => setAbsente(true)}
                    className="absolute inset-0 h-full w-full object-cover"
                />
            ) : (
                <>
                    <div className="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10" />
                    <div className="absolute -bottom-12 -left-8 h-44 w-44 rounded-full bg-white/10" />
                    <span className="relative flex h-28 w-28 items-center justify-center rounded-[2rem] bg-white text-blue-800 shadow-2xl shadow-blue-950/30">
                        <Ico nom={icone} className="h-14 w-14" />
                    </span>
                </>
            )}
        </div>
    );
}

/* ------------------------------------------------------------------ */
/* Carte de suivi interactive (exemple)                                */
/* ------------------------------------------------------------------ */

function SuiviExemple() {
    const [etape, setEtape] = useState(0);
    const [auto, setAuto] = useState(true);

    useEffect(() => {
        if (!auto) {
            return;
        }

        const minuteur = setInterval(() => setEtape((e) => (e + 1) % ETAPES_SUIVI.length), 2300);

        return () => clearInterval(minuteur);
    }, [auto]);

    const choisir = (i) => {
        setEtape(i);
        setAuto(false);
    };
/*
    return (
        <div className="accueil-flotte relative w-full max-w-md rounded-3xl bg-white p-6 text-slate-800 shadow-2xl shadow-blue-950/40">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-blue-700">Exemple de suivi</p>
                    <p className="mt-1 text-lg font-bold text-slate-900">Votre commande</p>
                </div>
                <span className="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">
                    Étape {etape + 1} sur {ETAPES_SUIVI.length}
                </span>
            </div>

            <div className="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div className="h-full rounded-full bg-gradient-to-r from-blue-600 to-sky-400 transition-all duration-700" style={{ width: ((etape + 1) / ETAPES_SUIVI.length) * 100 + '%' }} />
            </div>

            <ol className="mt-5 space-y-1">
                {ETAPES_SUIVI.map((e, i) => {
                    const faite = i < etape;
                    const actuelle = i === etape;

                    return (
                        <li key={e.libelle}>
                            <button
                                type="button"
                                onClick={() => choisir(i)}
                                aria-current={actuelle ? 'step' : undefined}
                                className={'flex w-full items-start gap-3 rounded-xl px-2 py-2 text-left transition ' + (actuelle ? 'bg-blue-50' : 'hover:bg-slate-50')}
                            >
                                <span
                                    className={
                                        'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold transition ' +
                                        (faite
                                            ? 'bg-blue-700 text-white'
                                            : actuelle
                                                ? 'bg-white text-blue-800 ring-4 ring-blue-200'
                                                : 'bg-slate-100 text-slate-400')
                                    }
                                >
                                    {faite ? <Ico nom="check" className="h-4 w-4" /> : i + 1}
                                </span>
                                <span className="min-w-0">
                                    <span className={'block text-sm ' + (actuelle ? 'font-bold text-blue-900' : faite ? 'font-medium text-slate-700' : 'text-slate-400')}>{e.libelle}</span>
                                    {actuelle && <span className="mt-0.5 block text-xs text-slate-500">{e.detail}</span>}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ol>

            <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
                <p className="text-xs text-slate-400">Cliquez sur une étape pour l'explorer.</p>
                <button
                    type="button"
                    onClick={() => setAuto((a) => !a)}
                    className="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-800 transition hover:bg-blue-50"
                >
                    <Ico nom={auto ? 'pause' : 'lecture'} className="h-3.5 w-3.5" />
                    {auto ? 'Pause' : 'Lecture'}
                </button>
            </div>
        </div>
    ); */
}

/* ------------------------------------------------------------------ */
/* Chiffres clés                                                       */
/* ------------------------------------------------------------------ */

function ChiffreCle({ cible, formater = (n) => String(n), libelle, indisponible = false, delai: attente = 0 }) {
    const [ref, vu] = useVu(0.4);
    const valeur = useCompteur(cible, vu);

    return (
        <div ref={ref} style={{ transitionDelay: attente + 'ms' }} className="px-5 py-8 text-center sm:px-6">
            <p className="text-3xl font-extrabold tracking-tight text-blue-900 sm:text-4xl">{indisponible ? '—' : formater(valeur)}</p>
            <p className="mt-2 text-xs font-medium text-slate-500 sm:text-sm">{libelle}</p>
        </div>
    );
}

/* ------------------------------------------------------------------ */
/* Page                                                                */
/* ------------------------------------------------------------------ */

const FOND_HERO = {
    backgroundImage:
        'radial-gradient(52rem 30rem at 10% -5%, rgba(59,130,246,.45), transparent 70%),' +
        'radial-gradient(44rem 28rem at 100% 100%, rgba(14,165,233,.30), transparent 70%),' +
        'linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px),' +
        'linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px)',
    backgroundSize: 'auto, auto, 56px 56px, 56px 56px',
};

const CHEMIN = 'M0 128 C 180 40, 330 150, 540 88 S 880 20, 1200 104';

const BOUTON_CLAIR =
    'inline-flex items-center justify-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-blue-900 shadow-lg shadow-blue-950/20 transition duration-200 hover:-translate-y-0.5 hover:bg-blue-50 hover:shadow-xl';
const BOUTON_FANTOME =
    'inline-flex items-center justify-center gap-2 rounded-xl bg-white/10 px-6 py-3.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/35 transition duration-200 hover:-translate-y-0.5 hover:bg-white/20';

export default function Accueil({ apercu }) {
    const [defile, setDefile] = useState(false);
    const [progression, setProgression] = useState(0);
    const [barreMobile, setBarreMobile] = useState(false);
    const [quartier, setQuartier] = useState(0);
    const [profil, setProfil] = useState('client');
    const [ouverte, setOuverte] = useState(0);

    useEffect(() => {
        const surDefilement = () => {
            const y = window.scrollY;
            const total = document.documentElement.scrollHeight - window.innerHeight;

            setDefile(y > 24);
            setBarreMobile(y > 520);
            setProgression(total > 0 ? Math.min(100, (y / total) * 100) : 0);
        };

        surDefilement();
        window.addEventListener('scroll', surDefilement, { passive: true });

        return () => window.removeEventListener('scroll', surDefilement);
    }, []);

    useEffect(() => {
        const minuteur = setInterval(() => setQuartier((q) => (q + 1) % QUARTIERS.length), 2600);

        return () => clearInterval(minuteur);
    }, []);

    const aller = (id) => (e) => {
        e.preventDefault();
        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const profilActif = PROFILS.find((p) => p.cle === profil);

    return (
        <>
            <Head title="Livraison à Antananarivo" />

            <style>{`
                @keyframes accueil-mot { from { opacity: 0; transform: translateY(.35em); } to { opacity: 1; transform: translateY(0); } }
                @keyframes accueil-flotte { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
                .accueil-mot { animation: accueil-mot .55s ease both; }
                .accueil-flotte { animation: accueil-flotte 6s ease-in-out infinite; }
                @media (prefers-reduced-motion: reduce) { .accueil-mot, .accueil-flotte { animation: none; } }
            `}</style>

            <div className="min-h-screen overflow-x-hidden bg-white text-slate-800">
                {/* ---------- Barre du haut ---------- */}
                <header
                    className={
                        'fixed inset-x-0 top-0 z-50 transition duration-300 ' +
                        (defile ? 'bg-white/90 shadow-sm shadow-slate-900/5 backdrop-blur-md' : 'bg-transparent')
                    }
                >
                    <div className="h-0.5 bg-transparent">
                        <div className="h-full bg-gradient-to-r from-blue-600 to-sky-400 transition-[width] duration-150" style={{ width: progression + '%' }} />
                    </div>

                    <nav className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                        <Link href="/">{defile ? <Marque /> : <Marque clair />}</Link>

                        <div className={'hidden items-center gap-1 text-sm font-medium md:flex ' + (defile ? 'text-slate-600' : 'text-blue-100')}>
                            {[
                                ['apercu', 'Suivi'],
                                ['atouts', 'Atouts'],
                                ['profils', 'Profils'],
                                ['faq', 'Questions'],
                            ].map(([id, libelle]) => (
                                <a
                                    key={id}
                                    href={'#' + id}
                                    onClick={aller(id)}
                                    className={'rounded-lg px-3 py-2 transition ' + (defile ? 'hover:bg-slate-100 hover:text-slate-900' : 'hover:bg-white/10 hover:text-white')}
                                >
                                    {libelle}
                                </a>
                            ))}
                        </div>

                        <div className="flex items-center gap-2">
                            <Link
                                href={route('login')}
                                className={'rounded-lg px-3 py-2 text-sm font-semibold transition ' + (defile ? 'text-blue-800 hover:bg-blue-50' : 'text-white hover:bg-white/10')}
                            >
                                Se connecter
                            </Link>
                            <Link
                                href={route('inscription')}
                                className={
                                    'hidden rounded-lg px-4 py-2.5 text-sm font-bold shadow-sm transition sm:inline-flex ' +
                                    (defile ? 'bg-blue-800 text-white hover:bg-blue-700' : 'bg-white text-blue-900 hover:bg-blue-50')
                                }
                            >
                                Créer un compte
                            </Link>
                        </div>
                    </nav>
                </header>

                {/* ---------- Bandeau d'accueil ---------- */}
                <section className="relative overflow-hidden bg-blue-950 text-white" style={FOND_HERO}>
                    <div className="relative mx-auto grid max-w-6xl items-center gap-14 px-4 pb-36 pt-32 sm:px-6 sm:pt-36 lg:grid-cols-[1.1fr_0.9fr] lg:px-8">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-blue-100 backdrop-blur">
                                <span className="relative flex h-2 w-2">
                                    <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                                    <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-400" />
                                </span>
                                AGENCE DE LIVRAISON · ANTANANARIVO
                            </span>

                            <h1 className="mt-7 text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-6xl">
                                Vos colis, livrés jusqu'à
                                <span className="mt-1 block min-h-[1.15em]">
                                    <span key={quartier} className="accueil-mot inline-block bg-gradient-to-r from-sky-300 via-blue-200 to-white bg-clip-text text-transparent">
                                        {QUARTIERS[quartier]}.
                                    </span>
                                </span>
                            </h1>

                            <p className="mt-6 max-w-xl text-base leading-8 text-blue-100 sm:text-lg">
                                Commandez en quelques instants, connaissez le prix avant de payer et suivez chaque colis étape par étape. Une agence, des livreurs, un seul espace.
                            </p>

                            <div className="mt-9 flex flex-wrap gap-3">
                                <Link href={route('inscription')} className={BOUTON_CLAIR}>
                                    Créer mon compte
                                    <Ico nom="fleche" className="h-4 w-4" />
                                </Link>
                                <Link href={route('login')} className={BOUTON_FANTOME}>
                                    Se connecter
                                </Link>
                            </div>

                            <ul className="mt-9 flex flex-wrap gap-x-6 gap-y-2 text-sm text-blue-100">
                                {['Compte gratuit', 'Prix connu avant de commander', 'Paiement à la livraison possible'].map((texte) => (
                                    <li key={texte} className="flex items-center gap-2">
                                        <Ico nom="check" className="h-4 w-4 text-emerald-300" />
                                        {texte}
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div id="apercu" className="scroll-mt-24 justify-self-center lg:justify-self-end">
                            <SuiviExemple />
                        </div>
                    </div>

                    {/* Trajet de livraison animé */}
                    <svg className="pointer-events-none absolute bottom-0 left-0 h-36 w-full text-blue-300/40" viewBox="0 0 1200 160" fill="none" preserveAspectRatio="none" aria-hidden="true">
                        <path d={CHEMIN} stroke="currentColor" strokeWidth="2" strokeDasharray="5 11" strokeLinecap="round" />
                        <circle r="9" fill="white">
                            <animateMotion dur="11s" repeatCount="indefinite" path={CHEMIN} />
                        </circle>
                        <circle r="18" fill="white" opacity="0.18">
                            <animateMotion dur="11s" repeatCount="indefinite" path={CHEMIN} />
                        </circle>
                    </svg>
                </section>

                <main>
                    {/* ---------- Chiffres clés ---------- */}
                    <section className="relative z-10 mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-8">
                        <div className="grid divide-y divide-slate-100 overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-2xl shadow-slate-300/50 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                            <ChiffreCle cible={apercu.zones} indisponible={apercu.zones <= 0} libelle={apercu.zones > 1 ? 'Zones desservis' : 'Zone desservi'} />
                            <ChiffreCle
                                cible={apercu.a_partir_de ?? 0}
                                indisponible={!apercu.a_partir_de}
                                formater={(n) => 'Dès ' + ar(n)}
                                libelle="pour un petit colis en standard"
                            />
                            <div className="px-5 py-8 text-center sm:px-6">
                                <p className="text-3xl font-extrabold tracking-tight text-blue-900 sm:text-4xl">{delai(apercu.delai_express_heures)}</p>
                                <p className="mt-2 text-xs font-medium text-slate-500 sm:text-sm">de délai en livraison express</p>
                            </div>
                        </div>
                    </section>

                    {/* ---------- Atouts ---------- */}
                    <section id="atouts" className="mx-auto max-w-6xl scroll-mt-20 px-4 py-24 sm:px-6 lg:px-8">
                        <Apparition className="max-w-2xl">
                            <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Pourquoi nous choisir</span>
                            <h2 className="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Tout ce qu'il faut pour envoyer sereinement.</h2>
                            <p className="mt-4 text-base leading-7 text-slate-500">
                                Pas d'appel pour connaître l'état d'un colis, pas de prix à négocier : tout est visible, au même endroit.
                            </p>
                        </Apparition>

                        <div className="mt-12 grid gap-5 md:grid-cols-3">
                            <Apparition className="md:col-span-2">
                                <CarteHalo className="h-full">
                                    <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700 transition group-hover:bg-blue-800 group-hover:text-white">
                                        <Ico nom="suivi" className="h-6 w-6" />
                                    </span>
                                    <h3 className="mt-5 text-xl font-bold text-slate-900">Un suivi à chaque étape</h3>
                                    <p className="mt-2 max-w-xl text-sm leading-7 text-slate-500">
                                        De la prise en charge à la remise, vous voyez où en est chaque colis. Plus besoin d'appeler l'agence pour savoir.
                                    </p>
                                    <div className="mt-5 flex flex-wrap gap-2">
                                        {ETAPES_SUIVI.map((e) => (
                                            <span key={e.libelle} className="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                                {e.libelle}
                                            </span>
                                        ))}
                                    </div>
                                </CarteHalo>
                            </Apparition>

                            <Apparition delai={100}>
                                <CarteHalo className="h-full">
                                    <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700 transition group-hover:bg-blue-800 group-hover:text-white">
                                        <Ico nom="tarif" className="h-6 w-6" />
                                    </span>
                                    <h3 className="mt-5 text-xl font-bold text-slate-900">Des tarifs clairs</h3>
                                    <p className="mt-2 text-sm leading-7 text-slate-500">Un tarif par zone et par poids. Le prix est connu avant de commander.</p>
                                    <div className="mt-5 flex flex-wrap gap-1.5">
                                        {['1er', '2e', '3e', '4e', '5e', '6e'].map((n) => (
                                            <span key={n} className="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">
                                                {n}
                                            </span>
                                        ))}
                                    </div>
                                </CarteHalo>
                            </Apparition>

                            <Apparition delai={100}>
                                <CarteHalo className="h-full">
                                    <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700 transition group-hover:bg-blue-800 group-hover:text-white">
                                        <Ico nom="paiement" className="h-6 w-6" />
                                    </span>
                                    <h3 className="mt-5 text-xl font-bold text-slate-900">Un paiement souple</h3>
                                    <p className="mt-2 text-sm leading-7 text-slate-500">À l'agence ou à la livraison. Un seul paiement par commande, du montant exact.</p>
                                    <div className="mt-5 flex flex-wrap gap-1.5">
                                        {['Espèces', 'Mobile money', 'Carte'].map((mode) => (
                                            <span key={mode} className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                {mode}
                                            </span>
                                        ))}
                                    </div>
                                </CarteHalo>
                            </Apparition>

                            <Apparition delai={200} className="md:col-span-2">
                                <CarteHalo className="h-full">
                                    <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-700 transition group-hover:bg-blue-800 group-hover:text-white">
                                        <Ico nom="mobile" className="h-6 w-6" />
                                    </span>
                                    <h3 className="mt-5 text-xl font-bold text-slate-900">Des livreurs connectés</h3>
                                    <p className="mt-2 max-w-xl text-sm leading-7 text-slate-500">
                                        Chaque livreur reçoit sa tournée sur son téléphone, avec l'itinéraire et le numéro du client. Une livraison ou un échec est enregistré à l'instant, et l'agence le voit tout de suite.
                                    </p>
                                </CarteHalo>
                            </Apparition>
                        </div>
                    </section>

                    {/* ---------- Trois profils ---------- */}
                    <section id="profils" className="scroll-mt-20 bg-slate-50 py-24">
                        <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                            <Apparition className="mx-auto max-w-2xl text-center">
                                <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Un espace pour chacun</span>
                                <h2 className="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Chaque acteur a son propre espace.</h2>
                            </Apparition>

                            <Apparition delai={100}>
                                <div className="mx-auto mt-10 flex max-w-md justify-center rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200" role="tablist">
                                    {PROFILS.map((p) => (
                                        <button
                                            key={p.cle}
                                            type="button"
                                            role="tab"
                                            aria-selected={profil === p.cle}
                                            onClick={() => setProfil(p.cle)}
                                            className={
                                                'flex flex-1 items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition ' +
                                                (profil === p.cle ? 'bg-blue-800 text-white shadow' : 'text-slate-600 hover:bg-slate-100')
                                            }
                                        >
                                            <Ico nom={p.icone} className="h-4 w-4" />
                                            {p.titre}
                                        </button>
                                    ))}
                                </div>

                                <div key={profilActif.cle} className="accueil-mot mt-8 grid items-center gap-8 overflow-hidden rounded-3xl bg-white p-6 shadow-xl shadow-slate-200/60 ring-1 ring-slate-100 sm:p-10 lg:grid-cols-[1.2fr_0.8fr]" role="tabpanel">
                                    <div>
                                        <h3 className="text-2xl font-bold tracking-tight text-slate-900">{profilActif.accroche}</h3>
                                        <ul className="mt-6 space-y-3">
                                            {profilActif.points.map((point) => (
                                                <li key={point} className="flex items-start gap-3 text-sm leading-7 text-slate-600">
                                                    <span className="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                                                        <Ico nom="check" className="h-3 w-3" />
                                                    </span>
                                                    {point}
                                                </li>
                                            ))}
                                        </ul>
                                        <Link
                                            href={route(profilActif.lien)}
                                            className="mt-8 inline-flex items-center gap-2 rounded-xl bg-blue-800 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-blue-700"
                                        >
                                            {profilActif.bouton}
                                            <Ico nom="fleche" className="h-4 w-4" />
                                        </Link>
                                    </div>

                                    <ImageProfil cle={profilActif.cle} icone={profilActif.icone} />
                                </div>
                            </Apparition>
                        </div>
                    </section>

                    {/* ---------- Fonctionnement ---------- */}
                    <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 lg:px-8">
                        <Apparition className="mx-auto max-w-2xl text-center">
                            <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Comment ça marche</span>
                            <h2 className="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Trois étapes, une livraison.</h2>
                        </Apparition>

                        <div className="relative mt-16 grid gap-12 md:grid-cols-3">
                            <div className="absolute left-[17%] right-[17%] top-8 hidden h-px border-t-2 border-dashed border-blue-200 md:block" />

                            {[
                                ['01', 'Vous commandez', "Créez votre compte, choisissez la zone'de livraison et indiquez l'adresse."],
                                ['02', "L'agence prend vos colis", 'Elle les enregistre, calcule le prix exact selon leur poids et confirme votre commande.'],
                                ['03', 'Vos colis sont livrés', 'Un livreur les apporte à la porte. Vous suivez la progression depuis votre espace.'],
                            ].map(([numero, titre, texte], i) => (
                                <Apparition key={numero} delai={i * 120} className="relative text-center">
                                    <div className="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-800 text-lg font-extrabold text-white shadow-xl shadow-blue-900/20 ring-8 ring-white transition hover:-translate-y-1 hover:rotate-3">
                                        {numero}
                                    </div>
                                    <h3 className="mt-6 text-lg font-bold text-slate-900">{titre}</h3>
                                    <p className="mx-auto mt-3 max-w-xs text-sm leading-7 text-slate-500">{texte}</p>
                                </Apparition>
                            ))}
                        </div>
                    </section>

                    {/* ---------- Questions fréquentes ---------- */}
                    <section id="faq" className="scroll-mt-20 bg-slate-50 py-24">
                        <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                            <Apparition className="text-center">
                                <span className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Questions fréquentes</span>
                                <h2 className="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Vous vous demandez…</h2>
                            </Apparition>

                            <Apparition delai={100} className="mt-10 space-y-3">
                                {QUESTIONS.map((item, i) => {
                                    const ouvert = ouverte === i;

                                    return (
                                        <div key={item.q} className={'overflow-hidden rounded-2xl bg-white ring-1 transition ' + (ouvert ? 'shadow-lg shadow-slate-200/70 ring-blue-200' : 'ring-slate-200')}>
                                            <button
                                                type="button"
                                                onClick={() => setOuverte(ouvert ? null : i)}
                                                aria-expanded={ouvert}
                                                className="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                                            >
                                                <span className="text-sm font-semibold text-slate-900 sm:text-base">{item.q}</span>
                                                <span className={'flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition ' + (ouvert ? 'rotate-180 bg-blue-800 text-white' : 'bg-slate-100 text-slate-500')}>
                                                    <Ico nom="chevron" className="h-4 w-4" />
                                                </span>
                                            </button>

                                            <div className={'grid transition-[grid-template-rows] duration-300 ease-out ' + (ouvert ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]')}>
                                                <div className="overflow-hidden">
                                                    <p className="px-5 pb-5 text-sm leading-7 text-slate-600">{item.r}</p>
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </Apparition>
                        </div>
                    </section>

                    {/* ---------- Appel final ---------- */}
                    <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
                        <Apparition>
                            <div className="relative overflow-hidden rounded-[2rem] bg-blue-950 px-6 py-16 text-center text-white shadow-2xl shadow-blue-950/30 sm:px-12" style={FOND_HERO}>
                                <svg className="pointer-events-none absolute bottom-0 left-0 h-28 w-full text-blue-300/40" viewBox="0 0 1200 160" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                    <path d={CHEMIN} stroke="currentColor" strokeWidth="2" strokeDasharray="5 11" strokeLinecap="round" />
                                </svg>

                                <div className="relative">
                                    <IconeColis className="mx-auto h-12 w-12 text-blue-200" />
                                    <h2 className="mt-5 text-3xl font-extrabold tracking-tight sm:text-4xl">Votre premier colis part aujourd'hui.</h2>
                                    <p className="mx-auto mt-4 max-w-xl text-base leading-7 text-blue-100">
                                        Créez votre compte client en une minute, puis passez votre première commande. L'agence prend le relais.
                                    </p>
                                    <div className="mt-8 flex flex-wrap justify-center gap-3">
                                        <Link href={route('inscription')} className={BOUTON_CLAIR}>
                                            Créer mon compte
                                            <Ico nom="fleche" className="h-4 w-4" />
                                        </Link>
                                        <Link href={route('login')} className={BOUTON_FANTOME}>
                                            Se connecter
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </Apparition>
                    </section>
                </main>

                {/* ---------- Pied de page ---------- */}
                <footer className="border-t border-slate-100 bg-white pb-20 md:pb-0">
                    <div className="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                        <div className="flex flex-col items-center justify-between gap-6 sm:flex-row sm:items-start">
                            <div className="flex flex-col items-center gap-2 sm:items-start">
                                <Marque />
                                <p className="max-w-xs text-center text-xs leading-6 text-slate-400 sm:text-left">Votre service de livraison à Antananarivo.</p>
                            </div>

                            <div className="text-center sm:text-right">
                                <p className="text-sm font-semibold text-slate-700">Espace professionnel</p>
                                <p className="mt-1 text-xs leading-6 text-slate-500">Agents et livreurs : utilisez le compte fourni par l'agence.</p>
                                <Link href={route('login')} className="mt-2 inline-block text-xs font-semibold text-blue-700 hover:underline">
                                    Se connecter
                                </Link>
                            </div>
                        </div>

                        <div className="mt-8 border-t border-slate-100 pt-5 text-center text-xs text-slate-400">© {new Date().getFullYear()} · Tous droits réservés.</div>
                    </div>
                </footer>

                {/* ---------- Barre d'action sur téléphone ---------- */}
                <div
                    className={
                        'fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 p-3 backdrop-blur transition duration-300 md:hidden ' +
                        (barreMobile ? 'translate-y-0' : 'translate-y-full')
                    }
                >
                    <Link
                        href={route('inscription')}
                        className="flex h-12 items-center justify-center rounded-xl bg-blue-800 text-sm font-bold text-white shadow-lg shadow-blue-900/20 hover:bg-blue-700"
                    >
                        Créer mon compte
                    </Link>
                </div>
            </div>
        </>
    );
}