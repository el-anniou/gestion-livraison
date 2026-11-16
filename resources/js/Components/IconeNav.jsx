// Une icône par entrée de menu, repérée par le nom de la route. Tracés simples, sans dépendance.
const TRACES = {
    accueil: (
        <>
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        </>
    ),
    commandes: (
        <>
            <rect x="5" y="3" width="14" height="18" rx="2" />
            <path d="M9 8h6M9 12h6M9 16h4" />
        </>
    ),
    colis: <path d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />,
    tournees: (
        <>
            <path d="M3 7h11v9H3z" />
            <path d="M14 10h4l3 3v3h-7" />
            <circle cx="7" cy="17.5" r="1.8" />
            <circle cx="17" cy="17.5" r="1.8" />
        </>
    ),
    paiements: (
        <>
            <rect x="2.5" y="5" width="19" height="14" rx="2" />
            <path d="M2.5 10h19M6 15h4" />
        </>
    ),
    client: (
        <>
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
        </>
    ),
    livreur: (
        <>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <circle cx="9" cy="11" r="2" />
            <path d="M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2M14 10h4M14 14h3" />
        </>
    ),
    zones: (
        <>
            <path d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
            <circle cx="12" cy="10.5" r="2.3" />
        </>
    ),
    tarifs: (
        <>
            <path d="M3 12.5V4h8.5l9 9a1.5 1.5 0 0 1 0 2.1l-6.4 6.4a1.5 1.5 0 0 1-2.1 0L3 12.5Z" />
            <circle cx="7.5" cy="8.5" r="1.2" />
        </>
    ),
    parametres: (
        <>
            <path d="M4 7h10M18 7h2M4 17h2M10 17h10" />
            <circle cx="16" cy="7" r="2" />
            <circle cx="8" cy="17" r="2" />
        </>
    ),
    utilisateurs: (
        <>
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20c0-3.6 2.9-5.5 6.5-5.5s6.5 1.9 6.5 5.5" />
            <circle cx="17" cy="9" r="2.6" />
            <path d="M17 14.5c2.7 0 4.5 1.5 4.5 4.5" />
        </>
    ),
};

const PAR_ROUTE = {
    dashboard: 'accueil',
    'commandes.index': 'commandes',
    'colis.index': 'colis',
    'gestion.tournees.index': 'tournees',
    'gestion.affectation.index': 'tournees',
    'paiements.index': 'paiements',
    'gestion.clients.index': 'client',
    'gestion.livreurs.index': 'livreur',
    'admin.zones.index': 'zones',
    'admin.tarifs.index': 'tarifs',
    'grille.index': 'tarifs',
    'admin.parametres.edit': 'parametres',
    'admin.utilisateurs.index': 'utilisateurs',
    'livreur.tournees.index': 'tournees',
};

export default function IconeNav({ route: nomRoute, className = 'h-5 w-5' }) {
    const trace = TRACES[PAR_ROUTE[nomRoute]] ?? <circle cx="12" cy="12" r="4" />;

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
            {trace}
        </svg>
    );
}