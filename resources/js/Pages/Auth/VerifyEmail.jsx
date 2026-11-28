import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const submit = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title="Email Verification" />

            <div className="mb-5 text-center">
                <p className="login-overline">Almost there</p>
                <h1 className="login-title">Verify your email</h1>
                <p className="login-subtitle">Click the link we emailed you to get started</p>
            </div>

            {status === 'verification-link-sent' && (
                <div className="notice success mb-5">
                    A new verification link has been sent to your email address.
                </div>
            )}

            <form onSubmit={submit} className="space-y-3">
                <button type="submit" className="btn-primary w-full" disabled={processing}>
                    Resend verification email
                </button>
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="btn-outline w-full"
                >
                    Log out
                </Link>
            </form>
        </GuestLayout>
    );
}
