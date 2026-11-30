import FlashMessage from '@/Components/FlashMessage';
import IconeNav from '@/Components/IconeNav';
import Marque from '@/Components/Marque';
import { Avatar } from '@/Components/Ui';
import { MENUS, ROLES, estCourant } from '@/navigation';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Les couleurs de la barre latérale : tout changement de teinte se fait ici
const COULEURS = {
    fond: 'bg-blue-950',
    filet: 'border-white/10',
    famille: 'text-blue-300/70',
    lien: 'text-blue-100/85 hover:bg-white/[0.07] hover:text-white',
    lienActif: 'bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-lg shadow-blue-950/50 ring-1 ring-inset ring-white/20',
    icone: 'text-blue-300/80 group-hover:text-sky-200',
    iconeActive: 'text-white',
};

// Le même fond que le bandeau de la page d'accueil : halos lumineux et grille discrète
const FOND_BARRE = {
    backgroundImage:
        'radial-gradient(22rem 16rem at 0% 0%, rgba(59,130,246,.35), transparent 70%),' +
        'radial-gradient(20rem 16rem at 100% 100%, rgba(14,165,233,.22), transparent 70%),' +
        'linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px),' +
        'linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px)',
    backgroundSize: 'auto, auto, 40px 40px, 40px 40px',
};

// La liste défile sans que la barre de défilement apparaisse (Firefox, Edge ancien ; Chrome et Safari via la classe)
const SANS_BARRE = { scrollbarWidth: 'none', msOverflowStyle: 'none' };

const TRAIT = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' };

function IconeProfil() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" {...TRAIT} aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
        </svg>
    );
}

function IconeSortie() {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" {...TRAIT} aria-hidden="true">
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
            <path d="M10 8l-4 4 4 4M6 12h11" />
        </svg>
    );
}

function LienMenu({ entree }) {
    const actif = estCourant(entree);

    return (
        <Link
            href={route(entree.route)}
            aria-current={actif ? 'page' : undefined}
            className={
                'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition duration-150 ' +
                (actif ? COULEURS.lienActif : COULEURS.lien)
            }
        >
            <IconeNav route={entree.route} className={'h-[19px] w-[19px] shrink-0 transition-colors ' + (actif ? COULEURS.iconeActive : COULEURS.icone)} />
            <span className="truncate">{entree.label}</span>
        </Link>
    );
}

/** Contenu de la barre latérale : marque, navigation par familles, puis la carte de l'utilisateur et ses deux boutons. */
function BarreLaterale({ user, menu, onNavigation }) {
    const surProfil = route().current('profile.*');

    return (
        <div className={'flex h-full flex-col ' + COULEURS.fond} style={FOND_BARRE}>
            <div className={'flex h-[72px] shrink-0 items-center border-b px-5 ' + COULEURS.filet}>
                <Link href={route('dashboard')} onClick={onNavigation} aria-label="Retour à l'accueil">
                    <Marque clair />
                </Link>
            </div>

            <nav
                className="flex-1 space-y-7 overflow-y-auto overscroll-contain px-3 py-6 [&::-webkit-scrollbar]:hidden"
                style={SANS_BARRE}
                aria-label="Navigation principale"
                onClick={onNavigation}
            >
                {menu.map((entree) =>
                    entree.groupe ? (
                        <div key={entree.groupe}>
                            <p className={'mb-2.5 flex items-center gap-2 px-3 text-[10px] font-bold uppercase tracking-[0.18em] ' + COULEURS.famille}>
                                <span className="h-1.5 w-1.5 rounded-full bg-sky-400/80" />
                                {entree.groupe}
                            </p>
                            <div className="space-y-1">
                                {entree.entrees.map((lien) => (
                                    <LienMenu key={lien.route} entree={lien} />
                                ))}
                            </div>
                        </div>
                    ) : (
                        <div key={entree.route} className="space-y-1">
                            <LienMenu entree={entree} />
                        </div>
                    ),
                )}
            </nav>

            <div className={'shrink-0 space-y-3 border-t p-3.5 ' + COULEURS.filet}>
                {/* Carte de l'utilisateur */}
                <div className="flex items-center gap-3 rounded-2xl bg-white/[0.06] p-3 ring-1 ring-inset ring-white/10">
                    <span className="relative shrink-0">
                        <Avatar prenom={user.prenom} nom={user.nom} className="h-11 w-11 bg-white text-blue-800" />
                        <span className="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-blue-950 bg-emerald-400" title="Connecté" />
                    </span>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-white">
                            {user.prenom} {user.nom}
                        </p>
                        <span className="mt-0.5 inline-block rounded-full bg-sky-400/15 px-2 py-0.5 text-[11px] font-semibold text-sky-200 ring-1 ring-inset ring-sky-300/20">
                            {ROLES[user.role]}
                        </span>
                    </div>
                </div>

                {/* Les deux boutons, pleine largeur et bien distincts */}
                <div className=" space-y-2">
                    <Link
                        href={route('profile.edit')}
                        onClick={onNavigation}
                        aria-current={surProfil ? 'page' : undefined}
                        className={
                            'flex h-10 w-full items-center justify-center gap-2 rounded-xl text-sm font-semibold transition duration-150 ' +
                            (surProfil
                                ? 'bg-white text-blue-900 shadow-lg shadow-blue-950/40'
                                : 'bg-white/10 text-white ring-1 ring-inset ring-white/25 hover:bg-white hover:text-blue-900')
                        }
                    >
                        <IconeProfil />
                        Mon profil
                    </Link>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-red-500/10 text-sm font-semibold text-red-200 ring-1 ring-inset ring-red-400/40 transition duration-150 hover:bg-red-500 hover:text-white hover:ring-red-500"
                    >
                        <IconeSortie />
                        Déconnexion
                    </Link>
                </div>
            </div>
        </div>
    );
}

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const menu = MENUS[user.role] ?? [];
    const [tiroirOuvert, setTiroirOuvert] = useState(false);

    return (
        <div className="min-h-screen bg-slate-100">
            {/* Menu latéral : écrans larges */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 shadow-2xl shadow-blue-950/20 lg:block">
                <BarreLaterale user={user} menu={menu} />
            </aside>

            {/* Tiroir : téléphones et tablettes */}
            {tiroirOuvert && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div className="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" onClick={() => setTiroirOuvert(false)} />
                    <aside className="absolute inset-y-0 left-0 w-72 shadow-2xl">
                        <BarreLaterale user={user} menu={menu} onNavigation={() => setTiroirOuvert(false)} />
                    </aside>
                </div>
            )}

            <div className="lg:pl-64">
                {/* Barre du haut : téléphones et tablettes seulement */}
                <div className={'sticky top-0 z-20 flex h-14 items-center gap-3 px-4 shadow-md lg:hidden ' + COULEURS.fond}>
                    <button
                        type="button"
                        onClick={() => setTiroirOuvert(true)}
                        className="rounded-lg p-2 text-blue-100 transition hover:bg-white/10"
                        aria-label="Ouvrir le menu"
                    >
                        <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                            <path strokeLinecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <Marque clair />
                </div>

                {header && (
                    <header className="border-b border-slate-200 bg-white">
                        <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">{header}</div>
                    </header>
                )}

                <main>
                    <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                        <FlashMessage />
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}