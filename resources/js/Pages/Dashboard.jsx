import DashboardClient from '@/Components/Dash/DashboardClient';
import DashboardLivreur from '@/Components/Dash/DashboardLivreur';
import DashboardPersonnel from '@/Components/Dash/DashboardPersonnel';
import { usePage } from '@inertiajs/react';

/** Chaque rôle a son accueil : vitrine des tarifs pour le client, pilotage pour le personnel, tournées pour le livreur. */
export default function Dashboard(props) {
    const role = usePage().props.auth.user.role;

    if (role === 'CLIENT') {
        return <DashboardClient {...props} />;
    }

    if (role === 'LIVREUR') {
        return <DashboardLivreur {...props} />;
    }

    return <DashboardPersonnel {...props} />;
}