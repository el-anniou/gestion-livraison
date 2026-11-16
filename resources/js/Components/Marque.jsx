/** Icône de colis. */
export function IconeColis({ className = 'h-6 w-6' }) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            strokeWidth="1.6"
            stroke="currentColor"
            className={className}
            aria-hidden="true"
        >
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"
            />
        </svg>
    );
}

/** Logo et nom de l'application. `clair` : version pour fond bleu. */
export default function Marque({ clair = false, className = '' }) {
    return (
        <div className={'flex items-center gap-3 ' + className}>
            <span
                className={
                    'flex h-10 w-10 items-center justify-center rounded-xl ' +
                    (clair ? 'bg-white/15 text-white' : 'bg-blue-900 text-white')
                }
            >
                <IconeColis className="h-6 w-6" />
            </span>
            <span>
                <span className={'block text-lg font-semibold leading-tight ' + (clair ? 'text-white' : 'text-gray-900')}>
                    Gestion Livraison
                </span>
                <span className={'block text-xs ' + (clair ? 'text-blue-200' : 'text-gray-500')}>Antananarivo</span>
            </span>
        </div>
    );
}