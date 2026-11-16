import Marque from '@/Components/Marque';
import { Link } from '@inertiajs/react';

/** Cadre des pages publiques (mot de passe oublié, réinitialisation...) : même univers que la connexion. */
export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-blue-950 via-blue-900 to-blue-800 px-4 py-10">
            <Link href="/">
                <Marque clair />
            </Link>

            <div className="mt-8 w-full max-w-md rounded-2xl bg-white px-6 py-6 shadow-xl">{children}</div>
        </div>
    );
}