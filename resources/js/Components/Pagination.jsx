import { Link } from '@inertiajs/react';

/** « &laquo; Previous », « Next &raquo; » ou « pagination.next » deviennent « Précédent » et « Suivant ». */
const libelle = (label) => {
    const minuscule = label.toLowerCase();

    if (minuscule.includes('previous') || minuscule.includes('précédent')) {
        return 'Précédent';
    }

    if (minuscule.includes('next') || minuscule.includes('suivant')) {
        return 'Suivant';
    }

    return label;
};

export default function Pagination({ links }) {
    // Précédent, une seule page, Suivant : rien à paginer
    if (!links || links.length <= 3) {
        return null;
    }

    return (
        <nav className="mt-6 flex flex-wrap items-center justify-center gap-1.5" aria-label="Pagination">
            {links.map((lien, i) => {
                const classes =
                    'min-w-[2.25rem] rounded-lg px-3 py-1.5 text-center text-sm font-medium transition ' +
                    (lien.active
                        ? 'bg-blue-800 text-white shadow-sm'
                        : lien.url
                          ? 'bg-white text-slate-700 ring-1 ring-inset ring-slate-200 hover:bg-slate-50'
                          : 'cursor-not-allowed bg-slate-50 text-slate-400 ring-1 ring-inset ring-slate-100');

                if (!lien.url) {
                    return (
                        <span key={i} className={classes}>
                            {libelle(lien.label)}
                        </span>
                    );
                }

                return (
                    <Link key={i} href={lien.url} preserveScroll className={classes}>
                        {libelle(lien.label)}
                    </Link>
                );
            })}
        </nav>
    );
}