import FlashMessage from '@/Components/FlashMessage';
import IconeNav from '@/Components/IconeNav';
import Marque from '@/Components/Marque';
import { MENUS, ROLES, estCourant } from '@/navigation';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

function LienMenu({ entree }) {
    const actif = estCourant(entree);

    return (
        <Link
            href={route(entree.route)}
            className={
                'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ' +
                (actif ? 'bg-white/15 text-white' : 'text-blue-100 hover:bg-white/10 hover:text-white')
            }
        >
            <IconeNav
                route={entree.route}
                className={'h-5 w-5 shrink-0 ' + (actif ? 'text-white' : 'text-blue-300 group-hover:text-white')}
            />
            {entree.label}
        </Link>
    );
}

/** Contenu du menu latéral : les entrées du rôle, regroupées en familles. */
function BarreLaterale({ user, menu, onNavigation }) {
    const initiales = ((user.prenom?.[0] ?? '') + (user.nom?.[0] ?? '')).toUpperCase();

    return (
        <div className="flex h-full flex-col bg-gradient-to-b from-blue-950 to-blue-900">
            <div className="px-5 py-5">
                <Link href={route('dashboard')}>
                    <Marque clair />
                </Link>
            </div>

            <nav className="flex-1 space-y-6 overflow-y-auto px-3 pb-6" onClick={onNavigation}>
                {menu.map((entree) =>
                    entree.groupe ? (
                        <div key={entree.groupe}>
                            <p className="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-blue-300/70">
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

            <div className="border-t border-white/10 p-4">
                <div className="flex items-center gap-3">
                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-sm font-semibold text-white">
                        {initiales}
                    </span>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium text-white">
                            {user.prenom} {user.nom}
                        </p>
                        <p className="text-xs text-blue-200">{ROLES[user.role]}</p>
                    </div>
                </div>

                <div className="mt-3 grid grid-cols-2 gap-2 text-center text-xs font-medium">
                    <Link
                        href={route('profile.edit')}
                        onClick={onNavigation}
                        className="rounded-lg bg-white/10 px-3 py-2 text-blue-50 transition hover:bg-white/20"
                    >
                        Mon profil
                    </Link>
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="rounded-lg bg-white/10 px-3 py-2 text-blue-50 transition hover:bg-red-500/80"
                    >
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
                    <div className="absolute inset-0 bg-slate-900/60" onClick={() => setTiroirOuvert(false)} />
                    <aside className="absolute inset-y-0 left-0 w-72 shadow-2xl">
                        <BarreLaterale user={user} menu={menu} onNavigation={() => setTiroirOuvert(false)} />
                    </aside>
                </div>
            )}

            <div className="lg:pl-64">
                {/* Barre du haut : téléphones et tablettes seulement */}
                <div className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:hidden">
                    <button
                        type="button"
                        onClick={() => setTiroirOuvert(true)}
                        className="rounded-lg p-2 text-slate-600 hover:bg-slate-100"
                        aria-label="Ouvrir le menu"
                    >
                        <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                            <path strokeLinecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <Marque />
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