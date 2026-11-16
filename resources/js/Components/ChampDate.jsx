import { CLASSE_CHAMP } from '@/Components/Ui';

/** La date du jour du poste (et non UTC : évite un décalage d'un jour tôt le matin), au format AAAA-MM-JJ. */
export const aujourdhui = () => new Date().toLocaleDateString('en-CA');

/** Champ date avec un lien « Aujourd'hui » : un clic remplit la date du jour. */
export default function ChampDate({ value, onChange, className = '', raccourci = true, ...props }) {
    const jour = aujourdhui();

    return (
        <div>
            <input type="date" value={value ?? ''} onChange={onChange} className={CLASSE_CHAMP + ' ' + className} {...props} />

            {raccourci && value !== jour && (
                <button
                    type="button"
                    onClick={() => onChange({ target: { value: jour } })}
                    className="mt-1 text-xs font-medium text-blue-700 hover:underline"
                >
                    Aujourd'hui
                </button>
            )}
        </div>
    );
}