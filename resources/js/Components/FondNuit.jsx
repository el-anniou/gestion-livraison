const FOND = {
    backgroundImage:
        'radial-gradient(50rem 28rem at 8% 0%, rgba(37,99,235,.40), transparent 70%),' +
        'radial-gradient(44rem 26rem at 100% 100%, rgba(14,165,233,.28), transparent 70%),' +
        'linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),' +
        'linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px)',
    backgroundSize: 'auto, auto, 48px 48px, 48px 48px',
};

/** Fond nuit des pages de connexion et d'inscription : grille, halos bleus et trajet de livraison pointillé. */
export default function FondNuit({ children, largeur = 'max-w-md' }) {
    return (
        <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-950 px-4 py-10" style={FOND}>
            <svg
                className="pointer-events-none absolute bottom-0 left-0 w-full text-blue-400/30"
                viewBox="0 0 1200 220"
                fill="none"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path d="M0 190 C 180 60, 320 220, 520 120 S 860 40, 1200 150" stroke="currentColor" strokeWidth="2" strokeDasharray="4 10" strokeLinecap="round" />
                <circle cx="520" cy="120" r="7" fill="currentColor" />
                <circle cx="1120" cy="132" r="9" fill="currentColor" />
            </svg>

            <div className={'relative w-full ' + largeur}>{children}</div>
        </div>
    );
}