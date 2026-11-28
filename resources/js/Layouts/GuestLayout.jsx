import ApplicationLogo from '@/Components/ApplicationLogo';
import Icon from '@/Components/Icon';
import { Head, Link } from '@inertiajs/react';

const highlights = [
    { icon: 'AddressBook', label: 'Contacts and lists in one place' },
    { icon: 'PaperPlaneTilt', label: 'Send bulk SMS in seconds' },
    { icon: 'Receipt', label: 'Delivery reports you can trust' },
];

export default function GuestLayout({ title, footer, children }) {
    return (
        <>
            {title && <Head title={title} />}
            <div className="grid min-h-screen w-full bg-surface lg:grid-cols-[1.05fr_0.95fr]">
                <aside className="relative hidden overflow-hidden bg-navy px-9 py-12 text-white sm:px-12 lg:flex lg:min-h-screen lg:flex-col lg:justify-center xl:px-20">
                    <div className="pointer-events-none absolute inset-0 ec-grain opacity-30" aria-hidden="true" />
                    <div className="pointer-events-none absolute inset-0 pingo-dots opacity-40" aria-hidden="true" />
                    <div className="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-primary/20 blur-3xl" aria-hidden="true" />
                    <div className="pointer-events-none absolute -bottom-40 -left-40 h-[32rem] w-[32rem] rounded-full border border-white/5" aria-hidden="true" />
                    <div className="pointer-events-none absolute -right-48 top-1/4 h-[38rem] w-[38rem] rounded-full border border-primary/10" aria-hidden="true" />

                    <div className="relative mx-auto w-full max-w-xl">
                        <Link href="/" className="inline-flex items-center gap-3 text-white">
                            <span className="grid h-12 w-12 place-items-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/30">
                                <ApplicationLogo className="h-6 w-6 fill-current" />
                            </span>
                            <span className="text-lg font-bold tracking-tight">Pingo</span>
                        </Link>

                        <p className="mt-10 text-[11px] font-bold uppercase tracking-[0.22em] text-accent">Ready when you are</p>
                        <h2 className="mt-4 text-4xl font-semibold tracking-tight text-white sm:text-5xl">
                            Every message,<br />
                            <span className="text-accent">right on time.</span>
                        </h2>
                        <p className="mt-5 max-w-lg text-sm leading-7 text-white/60 sm:text-base">
                            Bulk SMS SaaS for teams that need to reach customers fast. Import contacts,
                            send campaigns and follow delivery from one focused workspace.
                        </p>

                        <Link href="/" className="ec-action mt-7 !bg-primary">
                            Explore Pingo <Icon name="ArrowRight" size={15} />
                        </Link>

                        <ul className="mt-8 grid gap-3 text-sm text-white/70">
                            {highlights.map((item) => (
                                <li key={item.label} className="flex items-center gap-3">
                                    <span className="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white/10 text-accent">
                                        <Icon name={item.icon} size={16} />
                                    </span>
                                    <span>{item.label}</span>
                                </li>
                            ))}
                        </ul>

                        <p className="mt-10 border-t border-white/10 pt-6 text-sm text-white/45">
                            Bulk SMS · WhatsApp · OTP · Voice
                        </p>
                    </div>
                </aside>

                <main className="grid min-h-screen place-items-center px-5 py-10 sm:px-8 lg:px-12 xl:px-16">
                    <div className="w-full max-w-md">
                        <div className="rounded-3xl border border-border bg-card p-7 shadow-[0_24px_80px_-32px_rgba(32,39,52,0.28)] sm:p-9">
                            <div className="mb-7 flex items-center justify-between">
                                <Link href="/" className="grid h-11 w-11 place-items-center rounded-2xl bg-primary text-white lg:hidden" aria-label="Pingo home">
                                    <ApplicationLogo className="h-6 w-6 fill-current" />
                                </Link>
                                <span className="hidden text-sm font-bold tracking-tight text-ink lg:block">Pingo</span>
                                <Link href="/" className="text-xs font-semibold text-primary hover:underline">Back to site</Link>
                            </div>
                            {children}
                        </div>
                        <p className="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
                            {footer ?? 'Pingo · Bulk SMS SaaS'}
                        </p>
                    </div>
                </main>
            </div>
        </>
    );
}
