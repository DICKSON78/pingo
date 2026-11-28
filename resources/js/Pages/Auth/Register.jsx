import GoogleButton from '@/Components/GoogleButton';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Register() {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const firstError = Object.values(errors)[0];

    return (
        <GuestLayout
            footer={
                <>
                    Already registered?{' '}
                    <Link href={route('login')} className="font-semibold text-primary hover:underline">
                        Sign in
                    </Link>
                </>
            }
        >
            <Head title="Register" />

            <div className="mb-6">
                <p className="text-[10px] font-bold uppercase tracking-[0.18em] text-primary">Get started</p>
                <h1 className="mt-2 text-2xl font-semibold tracking-tight text-ink">Create your account</h1>
                <p className="mt-2 text-sm leading-6 text-muted">Start sending bulk SMS with Pingo — no setup fees.</p>
            </div>

            <GoogleButton />

            <div className="my-6 flex items-center gap-3">
                <span className="h-px flex-1 bg-border" />
                <span className="text-[11px] font-semibold uppercase tracking-wider text-muted">or create with email</span>
                <span className="h-px flex-1 bg-border" />
            </div>

            {firstError && (
                <div className="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4" role="alert">
                    <p className="text-sm font-medium text-rose-700">{firstError}</p>
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <div>
                    <InputLabel htmlFor="name" value="Full name" className="!mb-1.5" />
                    <div className="relative">
                        <Icon name="UsersThree" size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
                        <TextInput
                            id="name"
                            name="name"
                            value={data.name}
                            className="login-input block w-full !pl-11"
                            autoComplete="name"
                            placeholder="Your name"
                            isFocused={true}
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                    </div>
                    <InputError message={errors.name} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email address" className="!mb-1.5" />
                    <div className="relative">
                        <Icon name="Envelope" size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
                        <TextInput
                            id="email"
                            type="email"
                            name="email"
                            value={data.email}
                            className="login-input block w-full !pl-11"
                            placeholder="you@company.com"
                            autoComplete="username"
                            onChange={(e) => setData('email', e.target.value)}
                            required
                        />
                    </div>
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Password" className="!mb-1.5" />
                    <div className="relative">
                        <Icon name="Shield" size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
                        <TextInput
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            className="login-input block w-full !pl-11 !pr-11"
                            autoComplete="new-password"
                            placeholder="At least 8 characters"
                            onChange={(e) => setData('password', e.target.value)}
                            required
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword((visible) => !visible)}
                            className="absolute inset-y-0 right-0 flex items-center pr-3.5 text-muted/60 transition hover:text-primary"
                            aria-label={showPassword ? 'Hide password' : 'Show password'}
                        >
                            <Icon name={showPassword ? 'EyeSlash' : 'Eye'} size={17} />
                        </button>
                    </div>
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="password_confirmation" value="Confirm password" className="!mb-1.5" />
                    <div className="relative">
                        <Icon name="Shield" size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
                        <TextInput
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            value={data.password_confirmation}
                            className="login-input block w-full !pl-11"
                            autoComplete="new-password"
                            placeholder="••••••••"
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            required
                        />
                    </div>
                    <InputError message={errors.password_confirmation} className="mt-2" />
                </div>

                <button type="submit" className="btn-primary w-full !rounded-xl !py-2.5 text-sm font-bold uppercase tracking-wide" disabled={processing}>
                    Create account
                </button>
            </form>
        </GuestLayout>
    );
}
