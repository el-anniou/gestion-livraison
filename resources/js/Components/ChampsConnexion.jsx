import { useState } from 'react';

const TRAIT = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.7, strokeLinecap: 'round', strokeLinejoin: 'round' };

export function Enveloppe() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3 7 9 6 9-6" />
        </svg>
    );
}

export function Cadenas() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <rect x="5" y="11" width="14" height="9" rx="2" />
            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
        </svg>
    );
}

export function Telephone() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" />
        </svg>
    );
}

export function Epingle() {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <path d="M12 21s-6.5-5.4-6.5-10.5a6.5 6.5 0 0 1 13 0C18.5 15.6 12 21 12 21Z" />
            <circle cx="12" cy="10.5" r="2.3" />
        </svg>
    );
}

/** Œil ouvert (mot de passe masqué : cliquer pour l'afficher) ou œil barré (mot de passe affiché). */
export function Oeil({ barre }) {
    return (
        <svg viewBox="0 0 24 24" className="h-5 w-5" {...TRAIT}>
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            {barre && <path d="M4 4l16 16" />}
        </svg>
    );
}

export const CHAMP =
    'block w-full rounded-xl border-slate-300 bg-white py-3 text-slate-900 shadow-sm placeholder:text-slate-400 ' +
    'focus:border-blue-600 focus:ring-blue-600';

/** Champ avec une icône à gauche. */
export function ChampIcone({ icone, className = '', ...props }) {
    return (
        <div className="relative mt-1.5">
            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">{icone}</span>
            <input {...props} className={CHAMP + ' pl-11 pr-4 ' + className} />
        </div>
    );
}

/** Mot de passe avec l'œil pour l'afficher ou le masquer. */
export function ChampMotDePasse({ id, value, onChange, autoComplete, placeholder = '••••••••', autoFocus = false }) {
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative mt-1.5">
            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <Cadenas />
            </span>
            <input
                id={id}
                name={id}
                type={visible ? 'text' : 'password'}
                value={value}
                className={CHAMP + ' pl-11 pr-12'}
                autoComplete={autoComplete}
                autoFocus={autoFocus}
                placeholder={placeholder}
                onChange={onChange}
            />
            <button
                type="button"
                onClick={() => setVisible((v) => !v)}
                aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                aria-pressed={visible}
                className="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3.5 text-slate-400 transition hover:text-blue-700 focus:outline-none focus-visible:text-blue-700"
            >
                <Oeil barre={visible} />
            </button>
        </div>
    );
}