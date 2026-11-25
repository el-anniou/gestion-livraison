import InputError from '@/Components/InputError';
import { Link } from '@inertiajs/react';

/** Classe commune des champs de formulaire. */
export const CLASSE_CHAMP =
    'block w-full rounded-lg border-slate-300 text-slate-900 shadow-sm placeholder:text-slate-400 ' +
    'focus:border-blue-600 focus:ring-blue-600 disabled:bg-slate-100 disabled:text-slate-500';

/** En-tête d'une page : titre, description, actions à droite. */
export function EnTete({ titre, description, actions }) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 className="text-xl font-semibold leading-tight text-slate-900">{titre}</h2>
                {description && <p className="mt-1 max-w-2xl text-sm text-slate-500">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Carte({ children, className = '' }) {
    return <div className={'rounded-2xl border border-slate-200 bg-white shadow-sm ' + className}>{children}</div>;
}

const BASE =
    'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition ' +
    'focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:opacity-60';

const VARIANTES = {
    primaire: 'bg-blue-800 text-white hover:bg-blue-700',
    secondaire: 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
};

export function BoutonLien({ href, variante = 'primaire', children }) {
    return (
        <Link href={href} className={BASE + ' ' + VARIANTES[variante]}>
            {children}
        </Link>
    );
}

export function Bouton({ variante = 'primaire', type = 'button', className = '', ...props }) {
    return <button type={type} className={BASE + ' ' + VARIANTES[variante] + ' ' + className} {...props} />;
}

const TONS = {
    bleu: 'bg-blue-100 text-blue-800',
    ambre: 'bg-amber-100 text-amber-800',
    vert: 'bg-green-100 text-green-800',
    ardoise: 'bg-slate-200 text-slate-600',
};

/** Pastille chiffrée : un nombre, un libellé, éventuellement un lien. */
export function Stat({ libelle, valeur, detail, ton = 'bleu', href }) {
    const contenu = (
        <div className="flex items-center gap-4 p-5">
            <span className={'flex h-12 min-w-[3rem] items-center justify-center rounded-xl px-3 text-xl font-semibold ' + TONS[ton]}>
                {valeur}
            </span>
            <span className="min-w-0">
                <span className="block font-medium text-slate-900">{libelle}</span>
                {detail && <span className="block text-xs text-slate-500">{detail}</span>}
            </span>
        </div>
    );

    if (href) {
        return (
            <Link
                href={href}
                className="block rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-blue-300 hover:shadow-md"
            >
                {contenu}
            </Link>
        );
    }

    return <Carte>{contenu}</Carte>;
}

/** Tableau : `entetes` = [{ libelle, droite }], les lignes sont les enfants. `vide` affiche le message d'absence de données. */
export function Tableau({ entetes, children, vide = false, messageVide = 'Aucun élément.' }) {
    return (
        <Carte className="overflow-hidden">
            <div className="overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-200 text-sm">
                    <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            {entetes.map((entete, i) => (
                                <th key={i} className={'px-5 py-3 ' + (entete.droite ? 'text-right' : '')}>
                                    {entete.libelle}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {children}
                        {vide && (
                            <tr>
                                <td colSpan={entetes.length} className="px-5 py-10 text-center text-slate-500">
                                    {messageVide}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </Carte>
    );
}

/** Champ de formulaire : libellé, contrôle, aide, erreur. */
export function Champ({ id, libelle, aide, erreur, children }) {
    return (
        <div>
            <label htmlFor={id} className="block text-sm font-medium text-slate-700">
                {libelle}
            </label>
            <div className="mt-1.5">{children}</div>
            {aide && <p className="mt-1 text-xs text-slate-500">{aide}</p>}
            <InputError message={erreur} className="mt-2" />
        </div>
    );
}

/** Rond à initiales. */
export function Avatar({ prenom, nom, className = 'h-10 w-10' }) {
    const initiales = ((prenom?.[0] ?? '') + (nom?.[0] ?? '')).toUpperCase();

    return (
        <span
            className={'flex shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-800 ' + className}
        >
            {initiales}
        </span>
    );
}

/** Une paire libelle / valeur d'une carte d'informations. */
export function Info({ libelle, children }) {
    return (
        <div>
            <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{libelle}</dt>
            <dd className="mt-0.5 text-sm font-medium text-slate-900">{children}</dd>
        </div>
    );
}

/** Classes des onglets arrondis des listes. */
export const ONGLET = 'rounded-full px-4 py-1.5 text-sm font-medium transition ';
export const ONGLET_ACTIF = 'bg-blue-800 text-white shadow-sm';
export const ONGLET_INACTIF = 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';
export const ONGLET_ALERTE = 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-200 hover:bg-red-100';