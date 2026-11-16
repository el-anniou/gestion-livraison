export const nombre = (n) => Number(n ?? 0).toLocaleString('fr-FR');

const RELATIF = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' });

/** « à l'instant », « il y a 5 minutes », « hier »… */
export function tempsRelatif(iso, maintenant = Date.now()) {
    const secondes = Math.round((new Date(iso).getTime() - maintenant) / 1000);
    const absolu = Math.abs(secondes);

    if (absolu < 45) return "à l'instant";
    if (absolu < 3600) return RELATIF.format(Math.round(secondes / 60), 'minute');
    if (absolu < 86400) return RELATIF.format(Math.round(secondes / 3600), 'hour');

    return RELATIF.format(Math.round(secondes / 86400), 'day');
}

/** « 2026-11-15 » devient « 15 nov. ». */
export const jourCourt = (jour) =>
    new Date(jour + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });

/** « 2026-11-15 » devient « dim. 15 nov. ». */
export const jourComplet = (jour) =>
    new Date(jour + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });

/** 0,5 s'écrit « 0,5 » ; 2 s'écrit « 2 ». */
export const kg = (valeur) => String(Number(valeur)).replace('.', ',');

/** 72 h s'écrit « 3 jours » ; 24 h « 1 jour » ; 36 h « 36 h ». */
export const delai = (heures) => {
    if (heures % 24 === 0) {
        const jours = heures / 24;

        return jours + (jours > 1 ? ' jours' : ' jour');
    }

    return heures + ' h';
};

/** 1,5 s'écrit « × 1,5 ». */
export const coefficient = (valeur) => '× ' + String(valeur).replace('.', ',');

/** « Centre-ville : Analakely, Isotry » devient [« Analakely », « Isotry »]. */
export const quartiers = (description) => {
    if (!description) return [];

    const liste = description.includes(':') ? description.split(':').slice(1).join(':') : description;

    return liste
        .split(',')
        .map((quartier) => quartier.trim())
        .filter(Boolean);
};