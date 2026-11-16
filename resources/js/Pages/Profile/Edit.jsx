import { Avatar, Carte, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ROLES } from '@/navigation';
import { Head, usePage } from '@inertiajs/react';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status }) {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout header={<EnTete titre="Mon profil" description="Vos informations personnelles et votre mot de passe." />}>
            <Head title="Mon profil" />

            <div className="max-w-3xl space-y-6">
                <Carte className="flex items-center gap-4 p-6">
                    <Avatar prenom={user.prenom} nom={user.nom} className="h-14 w-14 text-lg" />
                    <div className="min-w-0">
                        <p className="truncate text-lg font-semibold text-slate-900">
                            {user.prenom} {user.nom}
                        </p>
                        <p className="truncate text-sm text-slate-500">{user.email}</p>
                        <span className="mt-1 inline-block rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                            {ROLES[user.role]}
                        </span>
                    </div>
                </Carte>

                <Carte className="p-6 sm:p-8">
                    <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} className="max-w-xl" />
                </Carte>

                <Carte className="p-6 sm:p-8">
                    <UpdatePasswordForm className="max-w-xl" />
                </Carte>
            </div>
        </AuthenticatedLayout>
    );
}