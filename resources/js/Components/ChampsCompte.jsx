import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';

/** Champs communs à un compte client ou livreur : identité, contact, mot de passe. */
export default function ChampsCompte({ data, setData, errors, creation }) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel htmlFor="nom" value="Nom" />
                    <TextInput
                        id="nom"
                        className="mt-1 block w-full"
                        value={data.nom}
                        onChange={(e) => setData('nom', e.target.value)}
                        isFocused
                    />
                    <InputError message={errors.nom} className="mt-2" />
                </div>
                <div>
                    <InputLabel htmlFor="prenom" value="Prénom" />
                    <TextInput
                        id="prenom"
                        className="mt-1 block w-full"
                        value={data.prenom}
                        onChange={(e) => setData('prenom', e.target.value)}
                    />
                    <InputError message={errors.prenom} className="mt-2" />
                </div>
            </div>

            <div>
                <InputLabel htmlFor="email" value="Adresse e-mail (identifiant de connexion)" />
                <TextInput
                    id="email"
                    type="email"
                    className="mt-1 block w-full"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                />
                <InputError message={errors.email} className="mt-2" />
            </div>

            <div>
                <InputLabel htmlFor="telephone" value="Téléphone (obligatoire)" />
                <TextInput
                    id="telephone"
                    type="tel"
                    className="mt-1 block w-full"
                    value={data.telephone}
                    onChange={(e) => setData('telephone', e.target.value)}
                />
                <InputError message={errors.telephone} className="mt-2" />
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel
                        htmlFor="password"
                        value={creation ? 'Mot de passe initial' : 'Nouveau mot de passe (laisser vide pour ne pas changer)'}
                    />
                    <TextInput
                        id="password"
                        type="password"
                        className="mt-1 block w-full"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="new-password"
                    />
                    <InputError message={errors.password} className="mt-2" />
                </div>
                <div>
                    <InputLabel htmlFor="password_confirmation" value="Confirmation du mot de passe" />
                    <TextInput
                        id="password_confirmation"
                        type="password"
                        className="mt-1 block w-full"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        autoComplete="new-password"
                    />
                </div>
            </div>
        </>
    );
}