import Icon from '@/Components/Icon';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status, deleteConfirmation = 'password' }) {
    return (
        <AuthenticatedLayout>
            <Head title="Profile" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="GearSix" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Profile</h1>
                        <p className="page-subtitle">Manage your account information and password.</p>
                    </div>
                </div>

                <section className="card">
                    <UpdateProfileInformationForm
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                        className="max-w-xl"
                    />
                </section>

                <section className="card">
                    <UpdatePasswordForm className="max-w-xl" />
                </section>

                <section className="card">
                    <DeleteUserForm className="max-w-xl" confirmWith={deleteConfirmation} />
                </section>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
