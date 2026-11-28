import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title="Forgot Password" />

            <div className="mb-5 text-center">
                <p className="login-overline">Account recovery</p>
                <h1 className="login-title">Forgot password?</h1>
                <p className="login-subtitle">We'll email you a password reset link</p>
            </div>

            {status && <div className="notice success mb-5">{status}</div>}

            <form onSubmit={submit} className="space-y-3">
                <div>
                    <InputLabel htmlFor="email" value="Email address" />
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="login-input block w-full"
                        placeholder="you@company.com"
                        isFocused={true}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <button type="submit" className="btn-primary mt-2 w-full" disabled={processing}>
                    Email password reset link
                </button>
            </form>

            <p className="mt-4 text-center text-xs text-muted">
                <Link href={route('login')} className="font-semibold text-primary hover:underline">
                    Back to sign in
                </Link>
            </p>
        </GuestLayout>
    );
}
