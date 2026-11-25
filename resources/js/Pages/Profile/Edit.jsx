
import { Avatar, Carte, EnTete } from '@/Components/Ui';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ROLES } from '@/navigation';
import { Head, usePage } from '@inertiajs/react';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status }) {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout
            header={
                <EnTete
                    titre="Mon profil"
                    description="Gérez vos informations personnelles et la sécurité de votre compte."
                />
            }
        >
            <Head title="Mon profil" />

            <div className="max-w-3xl space-y-6 pb-8">

                {/* Identité du compte */}
                <Carte className="overflow-hidden !p-0">
                    <div className="h-1.5 bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-500" />

                    <div className="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-7">
                        <div className="shrink-0">
                            <Avatar
                                prenom={user.prenom}
                                nom={user.nom}
                                className="h-16 w-16 text-xl ring-4 ring-blue-50"
                            />
                        </div>

                        <div className="min-w-0 flex-1">
                            <p className="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                Profil utilisateur
                            </p>

                            <h2 className="truncate text-xl font-bold tracking-tight text-slate-800">
                                {user.prenom} {user.nom}
                            </h2>

                            <p className="mt-1 truncate text-sm text-slate-500">
                                {user.email}
                            </p>

                            <div className="mt-3">
                                <span className="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                    <span className="h-1.5 w-1.5 rounded-full bg-blue-500" />
                                    {ROLES[user.role]}
                                </span>
                            </div>
                        </div>

                        <div className="hidden h-16 w-px bg-slate-100 sm:block" />

                        <div className="hidden text-right sm:block">
                            <p className="text-xs font-medium text-slate-400">
                                État du compte
                            </p>
                            <p className="mt-1 flex items-center justify-end gap-1.5 text-sm font-semibold text-emerald-600">
                                <span className="h-2 w-2 rounded-full bg-emerald-500" />
                                Actif
                            </p>
                        </div>
                    </div>
                </Carte>

                {/* Informations personnelles */}
                <Carte className="overflow-hidden !p-0">
                    <div className="border-b border-slate-100 px-5 py-5 sm:px-8">
                        <div className="flex items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    className="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth={1.8}
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0"
                                    />
                                </svg>
                            </div>

                            <div>
                                <h3 className="text-base font-bold text-slate-800">
                                    Informations personnelles
                                </h3>
                                <p className="mt-1 text-sm text-slate-500">
                                    Modifiez vos coordonnées et vos informations de profil.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="p-5 sm:p-8">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            className="max-w-xl"
                        />
                    </div>
                </Carte>

                {/* Sécurité du compte */}
                <Carte className="overflow-hidden !p-0">
                    <div className="border-b border-slate-100 px-5 py-5 sm:px-8">
                        <div className="flex items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    className="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    strokeWidth={1.8}
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-7a2 2 0 00-2-2H6a2 2 0 00-2 2v7a2 2 0 002 2zm10-11V7a4 4 0 00-8 0v3h8z"
                                    />
                                </svg>
                            </div>

                            <div>
                                <h3 className="text-base font-bold text-slate-800">
                                    Sécurité du compte
                                </h3>
                                <p className="mt-1 text-sm text-slate-500">
                                    Protégez votre compte en maintenant votre mot de passe à jour.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="p-5 sm:p-8">
                        <UpdatePasswordForm className="max-w-xl" />
                    </div>
                </Carte>

            </div>
        </AuthenticatedLayout>
    );
}
