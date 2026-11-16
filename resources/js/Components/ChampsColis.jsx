import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';

/** Champs d'un colis, utilisés par le formulaire de commande (une ligne par colis) et par le formulaire de colis. */
export default function ChampsColis({ valeurs, onChange, erreurs = {}, prefixe = '' }) {
    const id = (champ) => `${prefixe}${champ}`;

    return (
        <div className="space-y-4">
            <div>
                <InputLabel htmlFor={id('description')} value="Description" />
                <TextInput
                    id={id('description')}
                    className="mt-1 block w-full"
                    value={valeurs.description}
                    onChange={(e) => onChange('description', e.target.value)}
                />
                <InputError message={erreurs.description} className="mt-1" />
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel htmlFor={id('poids')} value="Poids (kg)" />
                    <TextInput
                        id={id('poids')}
                        type="number"
                        min="0"
                        step="0.01"
                        className="mt-1 block w-full"
                        value={valeurs.poids}
                        onChange={(e) => onChange('poids', e.target.value)}
                    />
                    <InputError message={erreurs.poids} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor={id('valeur_declaree')} value="Valeur déclarée (Ar)" />
                    <TextInput
                        id={id('valeur_declaree')}
                        type="number"
                        min="0"
                        step="1"
                        className="mt-1 block w-full"
                        value={valeurs.valeur_declaree}
                        onChange={(e) => onChange('valeur_declaree', e.target.value)}
                    />
                    <InputError message={erreurs.valeur_declaree} className="mt-1" />
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                {[
                    ['longueur', 'Longueur (cm)'],
                    ['largeur', 'Largeur (cm)'],
                    ['hauteur', 'Hauteur (cm)'],
                ].map(([champ, libelle]) => (
                    <div key={champ}>
                        <InputLabel htmlFor={id(champ)} value={libelle} />
                        <TextInput
                            id={id(champ)}
                            type="number"
                            min="0"
                            step="0.01"
                            className="mt-1 block w-full"
                            value={valeurs[champ] ?? ''}
                            onChange={(e) => onChange(champ, e.target.value)}
                        />
                        <InputError message={erreurs[champ]} className="mt-1" />
                    </div>
                ))}
            </div>

            <label className="flex items-center gap-2 text-sm text-gray-700">
                <Checkbox checked={!!valeurs.fragile} onChange={(e) => onChange('fragile', e.target.checked)} />
                Colis fragile
            </label>
            <InputError message={erreurs.fragile} />
        </div>
    );
}