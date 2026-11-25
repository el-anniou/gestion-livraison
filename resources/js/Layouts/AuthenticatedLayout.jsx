import FlashMessage from '@/Components/FlashMessage';
import IconeNav from '@/Components/IconeNav';
import Marque from '@/Components/Marque';
import { Avatar } from '@/Components/Ui';
import { MENUS, ROLES, estCourant } from '@/navigation';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Les couleurs de la barre latérale : tout changement de teinte se fait ici
const COULEURS = {
    fond: 'bg-blue-800',
    bordure: 'border-white/10',
    titre: 'text-blue-300/70',
    lien: 'text-blue-100/90 hover:bg-white/10 hover:text-white',
    lienActif: 'bg-white/15 text-white',
    icone: 'text-blue-300 group-hover:text-white',
    iconeActive: 'text-white',
    trait: 'bg-white',
    action: 'text-blue-100/90 hover:text-white',
    actionSortie: 'text-blue-100/90 hover:text-red-200',
};

// La liste défile sans que la barre de défilement apparaisse (Firefox, Edge ancien, Chrome, Safari)
const SANS_BARRE = {
    scrollbarWidth: 'none',
    msOverflowStyle: 'none',
};

function LienMenu({ entree }) {
    const actif = estCourant(entree);

    return (
        <Link
            href={route(entree.route)}
            aria-current={actif ? 'page' : undefined}
            className={
                'group relative flex items-center gap-3 rounded-md px-3 py-2 text-[13px] font-medium transition-colors ' +
                (actif ? COULEURS.lienActif : COULEURS.lien)
            }
        >
            {actif && <span className={'absolute inset-y-2 left-0 w-[3px] rounded-r ' + COULEURS.trait} aria-hidden="true" />}
            <IconeNav route={entree.route} className={'h-[18px] w-[18px] shrink-0 ' + (actif ? COULEURS.iconeActive : COULEURS.icone)} />
            {entree.label}
        </Link>
    );
}

/** Contenu de la barre latérale : les entrées du rôle, regroupées en familles, puis l'utilisateur. */
function BarreLaterale({ user, menu, onNavigation }) {
    return (
        <div className={'flex h-full flex-col ' + COULEURS.fond}>
            <div className="flex h-16 shrink-0 items-center px-5">
                <Link href={route('dashboard')} onClick={onNavigation}>
                    <Marque clair />
                </Link>
            </div>

            <nav
                className="flex-1 space-y-5 overflow-y-auto overscroll-contain px-3 py-3 [&::-webkit-scrollbar]:hidden"
                style={SANS_BARRE}
                onClick={onNavigation}
            >
                {menu.map((entree) =>
                    entree.groupe ? (
                        <div key={entree.groupe}>
                            <p className={'mb-1.5 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] ' + COULEURS.titre}>{entree.groupe}</p>
                            <div className="space-y-0.5">
                                {entree.entrees.map((lien) => (
                                    <LienMenu key={lien.route} entree={lien} />
                                ))}
                            </div>
                        </div>
                    ) : (
                        <div key={entree.route} className="space-y-0.5">
                            <LienMenu entree={entree} />
                        </div>
                    ),
                )}
            </nav>

            <div className={'shrink-0 border-t px-5 py-4 ' + COULEURS.bordure}>
                <div className="flex items-center gap-3">
                    <Avatar prenom={user.prenom} nom={user.nom} className="h-9 w-9 bg-white/15 text-white" />
                    <div className="min-w-0">
                        <p className="truncate text-[13px] font-semibold text-white">
                            {user.prenom} {user.nom}
                        </p>
                        <p className="text-xs text-blue-300">{ROLES[user.role]}</p>
                    </div>
                </div>

                <div className="mt-3 flex items-center gap-4 text-xs font-medium">
                    <Link href={route('profile.edit')} onClick={onNavigation} className={'transition-colors ' + COULEURS.action}>
                        Profil
                    </Link>
                    <Link href={route('logout')} method="post" as="button" className={'transition-colors ' + COULEURS.actionSortie}>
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
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block">
                <BarreLaterale user={user} menu={menu} />
            </aside>

            {/* Tiroir : téléphones et tablettes */}
            {tiroirOuvert && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div className="absolute inset-0 bg-slate-900/50" onClick={() => setTiroirOuvert(false)} />
                    <aside className="absolute inset-y-0 left-0 w-72 shadow-2xl">
                        <BarreLaterale user={user} menu={menu} onNavigation={() => setTiroirOuvert(false)} />
                    </aside>
                </div>
            )}

            <div className="lg:pl-64">
                {/* Barre du haut : téléphones et tablettes seulement */}
                <div className={'sticky top-0 z-20 flex h-14 items-center gap-3 px-4 lg:hidden ' + COULEURS.fond}>
                    <button
                        type="button"
                        onClick={() => setTiroirOuvert(true)}
                        className="rounded-md p-2 text-blue-100 hover:bg-white/10"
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