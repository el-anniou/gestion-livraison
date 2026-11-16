import InputError from '@/Components/InputError';
import { useState } from 'react';

/** Coordonnées GPS facultatives : le navigateur fournit la position, le livreur ne tape rien. */
export default function ChampPosition({ latitude, longitude, onChange, erreur }) {
    const [message, setMessage] = useState('');

    const localiser = () => {
        if (!navigator.geolocation) {
            setMessage("La géolocalisation n'est pas disponible sur cet appareil.");
            return;
        }

        setMessage('Recherche de la position…');

        navigator.geolocation.getCurrentPosition(
            (position) => {
                onChange(position.coords.latitude.toFixed(7), position.coords.longitude.toFixed(7));
                setMessage('');
            },
            () => setMessage("Position indisponible : vérifiez l'autorisation de localisation du navigateur."),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    const renseignee = latitude !== '' && longitude !== '';

    return (
        <div>
            <div className="flex flex-wrap items-center gap-3 text-sm">
                <button type="button" onClick={localiser} className="text-indigo-600 hover:underline">
                    Utiliser ma position
                </button>
                {renseignee && (
                    <>
                        <span className="text-gray-600">
                            {latitude}, {longitude}
                        </span>
                        <button type="button" onClick={() => onChange('', '')} className="text-gray-500 hover:underline">
                            Effacer
                        </button>
                    </>
                )}
            </div>
            {message && <p className="mt-1 text-xs text-gray-500">{message}</p>}
            <InputError message={erreur} className="mt-1" />
        </div>
    );
}