import { useState } from 'react';

/**
 * Position GPS facultative : le livreur peut la joindre à une livraison ou à un échec.
 * `onPosition(latitude, longitude)` reçoit les coordonnées (ou null, null quand elles sont retirées).
 * Le navigateur la demande à l'utilisateur ; elle ne fonctionne qu'en connexion sécurisée (https) ou sur localhost.
 */
export default function usePosition(onPosition) {
    const [etat, setEtat] = useState({ statut: 'inactif' });

    const demander = () => {
        if (!('geolocation' in navigator)) {
            setEtat({ statut: 'indisponible' });

            return;
        }

        setEtat({ statut: 'recherche' });

        navigator.geolocation.getCurrentPosition(
            (position) => {
                onPosition(position.coords.latitude, position.coords.longitude);
                setEtat({ statut: 'ok', precision: Math.round(position.coords.accuracy) });
            },
            () => setEtat({ statut: 'refuse' }),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 },
        );
    };

    const retirer = () => {
        onPosition(null, null);
        setEtat({ statut: 'inactif' });
    };

    return [etat, demander, retirer];
}