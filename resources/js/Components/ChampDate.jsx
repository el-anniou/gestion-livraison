import { CLASSE_CHAMP } from '@/Components/Ui';

/** La date du jour du poste (et non UTC : évite un décalage d'un jour tôt le matin), au format AAAA-MM-JJ. */
export const aujourdhui = () => new Date().toLocaleDateString('en-CA');

/**
 * Champ date : il affiche la date du jour quand rien n'est choisi, au lieu de « jj/mm/aaaa ».
 *
 * Dans un filtre, la valeur reste vide (donc le filtre n'est pas appliqué) tant que l'utilisateur n'a pas touché
 * au champ : dès qu'il clique dessus ou le modifie, la date affichée devient la date choisie.
 */
export default function ChampDate({ value, onChange, className = '', ...props }) {
    const jour = aujourdhui();

    return (
        <input
            type="date"
            value={value || jour}
            onChange={onChange}
            onClick={() => {
                if (!value) {
                    onChange({ target: { value: jour } });
                }
            }}
            className={CLASSE_CHAMP + ' ' + className}
            {...props}
        />
    );
}