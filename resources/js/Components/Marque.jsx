
/** Icône de colis. */

/** Icône moderne de colis. */
export function IconeColis({ className = 'h-6 w-6' }) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.6"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            <path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z" />
            <path d="M3.8 7.7 12 12l8.2-4.3" />
            <path d="M12 12v9" />
            <path d="m8.5 5 8.4 4.6v3.2" />
        </svg>
    );
}


/** Logo et nom de l'application. `clair` : version pour fond bleu. */
export default function Marque({ clair = false, className = '' }) {
    return (
        <div className={`flex items-center gap-3 ${className}`}>
            <span
                className={`
                    flex h-11 w-11 shrink-0 items-center justify-center
                    rounded-xl shadow-sm transition
                    ${clair
                        ? 'border border-white/15 bg-white/15 text-white'
                        : 'bg-gradient-to-br from-blue-800 to-blue-950 text-white'
                    }
                `}
            >
                <IconeColis className="h-6 w-6" />
            </span>

            <span className="min-w-0">
                <span
                    className={`
                        block text-[17px] font-bold leading-tight tracking-tight
                        ${clair ? 'text-white' : 'text-slate-900'}
                    `}
                >
                    Gestion Livraison
                </span>

                <span
                    className={`
                        mt-1 block text-[11px] font-medium tracking-wide
                        ${clair ? 'text-blue-200' : 'text-slate-500'}
                    `}
                >
                    ANTANANARIVO
                </span>
            </span>
        </div>
    );
}
