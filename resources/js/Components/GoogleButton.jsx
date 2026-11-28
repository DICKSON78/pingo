import GoogleIcon from '@/Components/GoogleIcon';
import { useState } from 'react';

export default function GoogleButton({ label = 'Continue with Google' }) {
    const [connecting, setConnecting] = useState(false);

    return (
        <a
            href={route('auth.google')}
            onClick={() => setConnecting(true)}
            className={`flex w-full items-center justify-center gap-3 rounded-xl border border-border bg-card px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-primary/40 hover:bg-primary-light hover:text-primary-dark ${
                connecting ? 'pointer-events-none opacity-70' : ''
            }`}
        >
            <GoogleIcon size={18} />
            <span>{connecting ? 'Connecting to Google…' : label}</span>
        </a>
    );
}
