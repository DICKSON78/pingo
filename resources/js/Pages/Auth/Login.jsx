import Checkbox from '@/Components/Checkbox';
import GoogleButton from '@/Components/GoogleButton';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Login({ status, canResetPassword }) {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    const firstError = Object.values(errors)[0];

    return (
        <GuestLayout
            footer={
                <>
                    New to Pingo?{' '}
                    <Link href={route('register')} className="font-semibold text-primary hover:underline">
                        Create an account
                    </Link>
                </>
            }
        >
            <Head title="Log in" />

            <div className="mb-6">
                <p className="text-[10px] font-bold uppercase tracking-[0.18em] text-primary">Sign in</p>
                <h1 className="mt-2 text-2xl font-semibold tracking-tight text-ink">Welcome back</h1>
                <p className="mt-2 text-sm leading-6 text-muted">Enter your details to access your workspace.</p>
            </div>

            {status && <div className="notice success mb-5">{status}</div>}
            {firstError && (
                <div className="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4" role="alert">
                    <p className="text-sm font-medium text-rose-700">{firstError}</p>
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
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
                            isFocused={true}
                            onChange={(e) => setData('email', e.target.value)}
                        />
                    </div>
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div>
                    <div className="mb-1.5 flex items-baseline justify-between gap-3">
                        <InputLabel htmlFor="password" value="Password" className="!mb-0" />
                        {canResetPassword && (
                            <Link href={route('password.request')} className="text-xs font-semibold text-primary hover:underline">
                                Forgot password?
                            </Link>
                        )}
                    </div>
                    <div className="relative">
                        <Icon name="Shield" size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
                        <TextInput
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            className="login-input block w-full !pl-11 !pr-11"
                            placeholder="••••••••"
                            autoComplete="current-password"
                            onChange={(e) => setData('password', e.target.value)}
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

                <label className="flex cursor-pointer items-center gap-2 pt-1">
                    <Checkbox
                        name="remember"
                        checked={data.remember}
                        onChange={(e) => setData('remember', e.target.checked)}
                    />
                    <span className="text-sm text-muted">Remember me</span>
                </label>

                <button type="submit" className="btn-primary w-full !rounded-xl !py-2.5 text-sm font-bold uppercase tracking-wide" disabled={processing}>
                    Log in
                </button>
            </form>

            <div className="my-6 flex items-center gap-3">
                <span className="h-px flex-1 bg-border" />
                <span className="text-[11px] font-semibold uppercase tracking-wider text-muted">or</span>
                <span className="h-px flex-1 bg-border" />
            </div>
            <GoogleButton />
        </GuestLayout>
    );
}
