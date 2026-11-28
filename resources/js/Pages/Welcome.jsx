import Icon from '@/Components/Icon';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const photos = {
    hero: '/images/real/africa-woman.jpg',
    dashboard: '/images/real/dashboard.png',
    phone: '/images/real/africa-phone.jpg',
    dar: '/images/real/tanzania-dar.jpg',
    arusha: '/images/real/tanzania-arusha.jpg',
    zanzibar: '/images/real/tanzania-zanzibar.jpg',
    platformBg: '/images/real/tanzania-dar.jpg',
    platformCall: '/images/real/tanzania-smartphone.jpg',
    platformDesk: '/images/real/tanzania-market.jpg',
};

const languages = ['Kiswahili', 'English', 'Arabic', 'French'];

const navItems = [
    ['#platform', 'Platform'],
    ['#channels', 'Channels'],
    ['#packages', 'Packages'],
    ['#developers', 'Developers'],
];

const channels = [
    { icon: 'ChatCircleDots', title: 'SMS', desc: 'Reach any phone with reliable bulk messaging.', tone: 'primary' },
    { icon: 'ChatCenteredDots', title: 'WhatsApp', desc: 'Send approved templates to engaged customers.', tone: 'info' },
    { icon: 'Phone', title: 'Voice', desc: 'Speak your message with call-outs and voice OTP.', tone: 'warning' },
    { icon: 'Code', title: 'Developer API', desc: 'Integrate messaging into your own systems.', tone: 'violet' },
];

const steps = [
    { icon: 'AddressBook', title: 'Build your audience', desc: 'Add contacts manually, import a CSV, or sync them from your provider.' },
    { icon: 'PaperPlaneTilt', title: 'Launch a campaign', desc: 'Write once, choose your sender name (your business name) and send to thousands.' },
    { icon: 'Receipt', title: 'Follow every delivery', desc: 'See sent, delivered and failed statuses for each recipient.' },
];

const faqs = [
    { q: 'What is bulk SMS?', a: 'Bulk SMS means writing one message and sending it to thousands of phone numbers at the same time, from one dashboard.' },
    { q: 'What can I send with Pingo?', a: 'SMS, WhatsApp template messages, voice call-outs and one-time passcodes — all from one dashboard.' },
    { q: 'How do credits work?', a: 'Buy a package, and credits are added to your wallet once your payment is confirmed. Each SMS recipient costs one credit.' },
    { q: 'Can my developers integrate Pingo?', a: 'Yes. Create an API token in the Developer API page and call the versioned REST endpoints with a bearer token.' },
    { q: 'What is a sender name?', a: 'It is the name your customers see as the sender of your SMS — usually your business name, for example PINGO. They recognise it instantly instead of seeing a random number.' },
    { q: 'Can I use my own sender name?', a: 'Yes. Request an approved sender name in the dashboard and select it when you compose a campaign.' },
    { q: 'How do I top up?', a: 'Choose a package and complete the payment prompt sent to your phone. Credits arrive as soon as payment is confirmed.' },
    { q: 'Which networks can I message?', a: 'Send to all major local networks from one dashboard.' },
];

export default function Welcome({ canLogin, canRegister, packages }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const [activeSection, setActiveSection] = useState('');

    useEffect(() => {
        const onScroll = () => {
            setScrolled(window.scrollY > 12);

            let current = '';
            navItems.forEach(([href]) => {
                const element = document.querySelector(href);

                if (element && element.getBoundingClientRect().top <= 120) {
                    current = href;
                }
            });

            setActiveSection(window.scrollY > 120 ? current : '');
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        onScroll();

        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
        };
    }, []);

    useEffect(() => {
        const elements = document.querySelectorAll('.ec-scroll-reveal');

        if (!('IntersectionObserver' in window)) {
            elements.forEach((element) => element.classList.add('is-shown'));

            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-shown');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        elements.forEach((element) => observer.observe(element));

        return () => observer.disconnect();
    }, []);

    return (
        <>
            <Head title="Pingo — Bulk SMS SaaS" />

            <div className="min-h-screen bg-surface text-ink">
                {/* Header */}
                <header
                    className={`sticky top-0 z-50 transition-all duration-300 ${
                        scrolled
                            ? 'border-b border-border bg-card shadow-sm'
                            : 'border-b border-transparent bg-surface/80 backdrop-blur-sm'
                    }`}
                >
                    <div className="ec-wrap flex h-[72px] items-center justify-between gap-4">
                        <Link href="/" className="group flex items-center gap-3">
                            <span className="grid h-10 w-10 place-items-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/20 transition-transform group-hover:-rotate-6">
                                <Icon name="ChatCircleDots" size={21} />
                            </span>
                            <span className="leading-tight">
                                <span className="block text-lg font-bold tracking-tight">Pingo</span>
                                <span className="hidden text-[10px] font-semibold uppercase tracking-[0.18em] text-muted sm:block">Bulk SMS SaaS</span>
                            </span>
                        </Link>

                        <nav className="hidden items-center gap-1 rounded-full border border-border bg-card/70 p-1 text-sm font-medium lg:flex" aria-label="Sections">
                            {navItems.map(([href, label]) => (
                                <a
                                    key={href}
                                    href={href}
                                    aria-current={activeSection === href ? 'location' : undefined}
                                    className={`rounded-full px-4 py-2 transition ${
                                        activeSection === href
                                            ? 'bg-primary !text-white shadow-sm shadow-primary/25'
                                            : 'text-muted hover:bg-primary-light hover:text-primary'
                                    }`}
                                >
                                    {label}
                                </a>
                            ))}
                        </nav>

                        <div className="flex items-center gap-2">
                            <span className="hidden items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-semibold text-muted md:flex">
                                <Icon name="Globe" size={14} className="text-primary" />
                                Go local
                            </span>
                            {canLogin && <Link href={route('login')} className="hidden text-sm font-semibold text-muted transition hover:text-primary sm:block">Log in</Link>}
                            {canRegister && (
                                <Link href={route('register')} className="ec-action !min-h-10 !px-5 !py-2 !text-sm">
                                    Get started <Icon name="ArrowRight" size={15} />
                                </Link>
                            )}
                            <button
                                type="button"
                                onClick={() => setMenuOpen((open) => !open)}
                                className="grid h-10 w-10 place-items-center rounded-xl border border-border bg-card text-ink lg:hidden"
                                aria-label="Toggle menu"
                                aria-expanded={menuOpen}
                            >
                                <Icon name={menuOpen ? 'X' : 'List'} size={20} />
                            </button>
                        </div>
                    </div>

                    {menuOpen && (
                        <div className="border-t border-border bg-card px-5 py-4 lg:hidden">
                            <div className="mx-auto flex max-w-6xl flex-col gap-1">
                                {navItems.map(([href, label]) => (
                                    <a
                                        key={href}
                                        href={href}
                                        onClick={() => setMenuOpen(false)}
                                        aria-current={activeSection === href ? 'location' : undefined}
                                        className={`rounded-xl px-4 py-3 text-sm font-semibold transition ${
                                            activeSection === href
                                                ? 'bg-primary !text-white shadow-sm shadow-primary/25'
                                                : 'text-muted hover:bg-primary-light hover:text-primary'
                                        }`}
                                    >
                                        {label}
                                    </a>
                                ))}
                                <div className="mt-3 flex gap-2 border-t border-border pt-4">
                                    {canLogin && <Link href={route('login')} className="btn-outline flex-1">Log in</Link>}
                                    {canRegister && <Link href={route('register')} className="btn-primary flex-1">Get started</Link>}
                                </div>
                            </div>
                        </div>
                    )}
                </header>

                {/* Hero */}
                <section className="relative overflow-hidden border-b border-border py-16 sm:py-24 lg:py-28">
                    <div className="pointer-events-none absolute inset-0 ec-grain opacity-40" aria-hidden="true" />
                    <div className="pointer-events-none absolute inset-0 pingo-dots" aria-hidden="true" />
                    <div className="pointer-events-none absolute inset-0 pingo-dots-wide" aria-hidden="true" />
                    <div className="pointer-events-none absolute -left-52 top-0 h-[36rem] w-[36rem] rounded-full bg-primary/10 blur-3xl" aria-hidden="true" />
                    <div className="pointer-events-none absolute -right-40 bottom-0 h-[28rem] w-[28rem] rounded-full bg-primary/5 blur-3xl" aria-hidden="true" />

                    <div className="ec-wrap relative grid items-center gap-14 lg:grid-cols-[1.06fr_0.94fr]">
                        <div>
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="ec-kicker"><Icon name="Globe" size={14} /> Bulk SMS SaaS</span>
                                <span className="hidden items-center gap-1.5 text-xs font-semibold text-muted sm:flex">
                                    <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                                    SMS · WhatsApp · OTP · Voice
                                </span>
                            </div>

                            <h1 className="ec-display mt-7 text-[2.7rem] sm:text-6xl lg:text-[4.3rem]">
                                Reach customers<br />
                                <span className="relative text-primary">
                                    wherever they are.
                                    <span className="absolute -bottom-2 left-0 h-1 w-24 rounded-full bg-primary/30" />
                                </span>
                            </h1>

                            <p className="ec-lead mt-7 max-w-xl">
                                Write one message and send bulk SMS to thousands of phones at once.
                                Build your audience, add WhatsApp, OTP and voice, and follow every
                                delivery — all from one workspace.
                            </p>

                            <div className="mt-9 flex flex-wrap items-center gap-3">
                                {canRegister && <Link href={route('register')} className="ec-action">Start for free <Icon name="ArrowRight" size={16} /></Link>}
                                <a href="#platform" className="ec-action-light">Explore the platform</a>
                            </div>

                            <div className="mt-12 grid max-w-xl grid-cols-3 divide-x divide-border border-t border-border pt-6">
                                {[
                                    { value: '1', label: 'credit = 1 SMS' },
                                    { value: '4', label: 'channels' },
                                    { value: '24/7', label: 'delivery' },
                                ].map((stat) => (
                                    <div key={stat.label} className="px-4 first:pl-0">
                                        <p className="text-2xl font-bold text-primary">{stat.value}</p>
                                        <p className="mt-1 text-xs text-muted">{stat.label}</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="relative">
                            <div className="absolute -inset-4 rounded-[2.5rem] bg-primary/5 blur-2xl" aria-hidden="true" />
                            <div className="relative overflow-hidden rounded-[2rem] border border-border bg-card shadow-[0_30px_70px_-30px_rgba(32,39,52,0.35)]">
                                <img src={photos.hero} alt="Business owner reaching customers by phone" className="h-[440px] w-full object-cover object-top sm:h-[480px]" />
                                <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-navy/90 via-navy/40 to-transparent p-6 pt-20 text-white">
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <p className="text-[10px] font-bold uppercase tracking-[0.2em] text-white/60">Live campaign</p>
                                            <p className="mt-1 text-lg font-semibold">Salamu za Idd · 2,480 recipients</p>
                                        </div>
                                        <span className="rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold ring-1 ring-white/20">Sending</span>
                                    </div>
                                    <div className="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-white/20">
                                        <div className="h-full w-3/4 rounded-full bg-primary" />
                                    </div>
                                    <div className="mt-2 flex justify-between text-[11px] text-white/70">
                                        <span>1,860 delivered</span>
                                        <span>75%</span>
                                    </div>
                                </div>
                            </div>
                            <div className="absolute -left-5 top-8 hidden items-center gap-3 rounded-2xl border border-border bg-card px-4 py-3 shadow-xl sm:flex">
                                <span className="grid h-10 w-10 place-items-center rounded-xl bg-primary-light text-primary"><Icon name="Globe" size={20} /></span>
                                <div>
                                    <p className="text-xs font-bold">Ready to send</p>
                                    <p className="text-[10px] text-muted">Your brand as sender</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Trust strip */}
                <section className="border-b border-border bg-card py-8">
                    <div className="ec-wrap flex flex-wrap items-center justify-center gap-x-10 gap-y-4 text-xs font-semibold uppercase tracking-[0.18em] text-muted">
                        <span className="flex items-center gap-2"><Icon name="ChatCircleDots" size={16} className="text-primary" /> Bulk SMS SaaS</span>
                        <span className="flex items-center gap-2"><Icon name="ChatCenteredDots" size={16} className="text-primary" /> WhatsApp</span>
                        <span className="flex items-center gap-2"><Icon name="Phone" size={16} className="text-primary" /> Voice</span>
                        <span className="flex items-center gap-2"><Icon name="Shield" size={16} className="text-primary" /> OTP</span>
                        <span className="flex items-center gap-2"><Icon name="Code" size={16} className="text-primary" /> API</span>
                        <span className="flex items-center gap-2"><Icon name="Receipt" size={16} className="text-primary" /> TZS pricing</span>
                    </div>
                </section>

                {/* Platform */}
                <section id="platform" className="ec-wrap py-20 sm:py-24">
                    <div className="max-w-3xl">
                        <span className="text-xs font-semibold uppercase tracking-[0.2em] text-primary">Bulk SMS SaaS</span>
                        <h2 className="ec-display mt-4 text-3xl sm:text-4xl">Everything you need to send bulk SMS.</h2>
                        <p className="ec-lead mt-4">
                            No plugin stack, no spreadsheets. Contacts, campaigns, credits and
                            delivery reports live together in one focused workspace built for
                            teams here.
                        </p>
                        <div className="mt-7 grid gap-3 sm:grid-cols-3">
                            {['Import and segment contacts', 'Send on multiple channels', 'Track results in real time'].map((item) => (
                                <div key={item} className="flex items-center gap-3 text-sm font-medium">
                                    <span className="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-primary-light text-primary"><Icon name="Check" size={15} /></span>
                                    {item}
                                </div>
                            ))}
                        </div>
                    </div>
                    <div className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {[
                            { icon: 'AddressBook', title: 'Contacts & lists', desc: 'Organise and target your audience.' },
                            { icon: 'PaperPlaneTilt', title: 'Campaigns', desc: 'Compose once, send to thousands.' },
                            { icon: 'Wallet', title: 'Credits', desc: 'Buy packages, watch your balance.' },
                            { icon: 'Receipt', title: 'Reports', desc: 'See what worked, recipient by recipient.' },
                        ].map((card) => (
                            <article key={card.title} className="ec-tile ec-scroll-reveal">
                                <span className="grid h-11 w-11 place-items-center rounded-xl bg-primary-light text-primary"><Icon name={card.icon} size={22} /></span>
                                <h3 className="mt-5 text-lg font-semibold">{card.title}</h3>
                                <p className="mt-2 text-sm leading-6 text-muted">{card.desc}</p>
                            </article>
                        ))}
                    </div>
                    <div className="relative mt-12 pb-8">
                        <div className="pointer-events-none absolute inset-x-16 top-1/2 h-40 -translate-y-1/2 rounded-full bg-primary/10 blur-3xl" aria-hidden="true" />
                        <div className="relative mx-auto max-w-4xl rounded-[2rem] border border-navy bg-navy p-3 shadow-[0_35px_80px_-30px_rgba(32,39,52,0.55)] sm:p-4">
                            <div className="flex items-center justify-between px-2 pb-3 sm:px-3">
                                <div className="flex items-center gap-1.5">
                                    <span className="h-2 w-2 rounded-full bg-primary" />
                                    <span className="h-2 w-2 rounded-full bg-white/20" />
                                    <span className="h-2 w-2 rounded-full bg-white/10" />
                                </div>
                                <span className="h-1.5 w-20 rounded-full bg-white/15 sm:w-28" aria-hidden="true" />
                                <span className="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/40">Pingo workspace</span>
                            </div>
                            <div className="overflow-hidden rounded-[1.25rem] border border-white/10 bg-surface">
                                <img src={photos.dashboard} alt="Pingo dashboard with contacts, campaigns, credits and delivery reports" className="block h-auto w-full" />
                            </div>
                            <div className="flex justify-center pt-3">
                                <span className="h-1 w-16 rounded-full bg-white/20" aria-hidden="true" />
                            </div>
                        </div>
                    </div>
                </section>

                {/* Channels */}
                <section id="channels" className="border-y border-border bg-card py-20 sm:py-24">
                    <div className="ec-wrap">
                        <div className="max-w-2xl">
                            <span className="text-xs font-semibold uppercase tracking-[0.2em] text-primary">Channels</span>
                            <h2 className="ec-display mt-4 text-3xl sm:text-4xl">Reach people the way they prefer.</h2>
                            <p className="ec-lead mt-4">Pick one channel or combine them in a single workflow.</p>
                        </div>
                        <div className="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {channels.map((channel) => (
                                <article key={channel.title} className="ec-tile ec-scroll-reveal">
                                    <span className={`stat-icon tone-${channel.tone}`}><Icon name={channel.icon} size={22} /></span>
                                    <h3 className="mt-5 text-lg font-semibold">{channel.title}</h3>
                                    <p className="mt-2 text-sm leading-6 text-muted">{channel.desc}</p>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Made for local business */}
                <section className="relative overflow-hidden border-y border-border bg-card py-20 sm:py-24">
                    <img src={photos.platformBg} alt="Busy street in an African city" className="absolute inset-0 h-full w-full object-cover object-center opacity-10" />
                    <div className="ec-wrap relative">
                        <div className="grid items-end gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                            <div>
                                <span className="ec-kicker"><Icon name="Globe" size={14} /> Made for local business</span>
                                <h2 className="ec-display mt-6 text-3xl sm:text-4xl">Built for the way business happens here.</h2>
                            </div>
                            <p className="ec-lead">
                                Local-language messages, your business name on every SMS and simple
                                credit top-ups — Pingo is designed for everyday businesses big and
                                small.
                            </p>
                        </div>

                        <div className="mt-12 grid gap-5 lg:grid-cols-[1.15fr_0.85fr]">
                            <div className="grid gap-4 sm:grid-cols-2">
                                {[
                                    { icon: 'Wallet', title: 'Simple top-ups', desc: 'Buy credits in TZS and watch your balance grow in your wallet.' },
                                    { icon: 'Receipt', title: 'Your name as sender', desc: 'Customers see your business name instead of a number, so they know the SMS is from you.' },
                                    { icon: 'Phone', title: 'Mobile-first workflow', desc: 'Manage contacts and launch campaigns from any device.' },
                                    { icon: 'Globe', title: 'Kiswahili ready', desc: 'Write in Kiswahili, English, Arabic or French — whatever your customers use.' },
                                ].map((item) => (
                                    <article key={item.title} className="ec-tile ec-scroll-reveal">
                                        <span className="grid h-11 w-11 place-items-center rounded-xl bg-primary-light text-primary"><Icon name={item.icon} size={22} /></span>
                                        <h3 className="mt-5 text-lg font-semibold">{item.title}</h3>
                                        <p className="mt-2 text-sm leading-6 text-muted">{item.desc}</p>
                                    </article>
                                ))}
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <figure className="aspect-[4/3] overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                                    <img src={photos.platformCall} alt="Customers using a smartphone" className="h-full w-full object-cover object-center" />
                                </figure>
                                <figure className="aspect-[4/3] overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                                    <img src={photos.platformDesk} alt="Trader at a local market" className="h-full w-full object-cover object-center" />
                                </figure>
                                <figcaption className="col-span-2 rounded-2xl bg-navy px-5 py-4 text-sm text-white/70">
                                    <span className="font-semibold text-white">Built for mobile-first teams</span> — message, top up and track every campaign from one place.
                                </figcaption>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Across the region */}
                <section className="border-y border-border bg-card py-20 sm:py-24">
                    <div className="ec-wrap grid items-center gap-12 lg:grid-cols-[1fr_1.1fr]">
                        <div>
                            <span className="ec-kicker"><Icon name="Globe" size={14} /> Across the region</span>
                            <h2 className="ec-display mt-6 text-3xl sm:text-4xl">Speak your customers' language.</h2>
                            <p className="ec-lead mt-4">
                                Run campaigns for audiences in every region with local sender
                                names and messages that feel personal — in the language your
                                customers actually use.
                            </p>
                            <div className="mt-6 flex flex-wrap gap-2">
                                {languages.map((language) => (
                                    <span key={language} className="rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-muted">{language}</span>
                                ))}
                            </div>
                        </div>
                        <div className="grid grid-cols-3 gap-3">
                            {[
                                { src: photos.dar, label: 'Dar es Salaam', alt: 'Street scene in Dar es Salaam', position: 'object-center' },
                                { src: photos.arusha, label: 'Arusha', alt: 'Maasai in the highlands', position: 'object-top' },
                                { src: photos.zanzibar, label: 'Zanzibar', alt: 'Market street in Stone Town, Zanzibar', position: 'object-top' },
                            ].map((place) => (
                                <figure key={place.label} className="aspect-[3/4] overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
                                    <img src={place.src} alt={place.alt} className={`h-full w-full object-cover ${place.position}`} />
                                    <figcaption className="px-3 py-2 text-xs font-semibold text-muted">{place.label}</figcaption>
                                </figure>
                            ))}
                        </div>
                    </div>
                </section>

                {/* How it works */}
                <section className="border-y border-border bg-card py-20 sm:py-24">
                    <div className="ec-wrap">
                        <div className="text-center">
                            <span className="text-xs font-semibold uppercase tracking-[0.2em] text-primary">How it works</span>
                            <h2 className="ec-display mt-4 text-3xl sm:text-4xl">From contacts to delivered in three steps.</h2>
                        </div>
                        <div className="mt-12 grid gap-5 md:grid-cols-3">
                            {steps.map((step, index) => (
                                <div key={step.title} className="relative rounded-2xl border border-border bg-surface p-6">
                                    <span className="absolute right-5 top-4 text-4xl font-bold text-primary/10">0{index + 1}</span>
                                    <span className="grid h-11 w-11 place-items-center rounded-xl bg-primary-light text-primary"><Icon name={step.icon} size={22} /></span>
                                    <h3 className="mt-5 text-lg font-semibold">{step.title}</h3>
                                    <p className="mt-2 text-sm leading-6 text-muted">{step.desc}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Packages */}
                <section id="packages" className="relative overflow-hidden border-y border-border bg-card py-20 sm:py-24">
                    <div className="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-primary to-transparent" aria-hidden="true" />
                    <div className="ec-wrap relative">
                        <div className="mx-auto max-w-2xl text-center">
                            <span className="ec-kicker"><Icon name="Wallet" size={14} /> Bulk SMS packages</span>
                            <h2 className="ec-display mt-6 text-3xl sm:text-4xl">Buy SMS that fits your volume.</h2>
                            <p className="ec-lead mt-4">Simple packages in TZS. Credits arrive as soon as your payment is confirmed.</p>
                        </div>

                        <div className="mt-14 grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {(packages ?? []).map((item, index) => {
                                const featured = index === 1;

                                return (
                                    <article
                                        key={item.id}
                                        className={`relative flex flex-col rounded-3xl border p-6 transition duration-300 ${
                                            featured
                                                ? 'border-navy bg-navy text-white shadow-[0_24px_60px_-28px_rgba(32,39,52,0.6)] lg:-translate-y-2'
                                                : 'border-border bg-surface hover:-translate-y-1 hover:border-primary hover:shadow-lg'
                                        }`}
                                    >
                                        {featured && (
                                            <span className="absolute -top-3 left-6 rounded-full bg-primary px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-lg">
                                                Best value
                                            </span>
                                        )}
                                        <span className={`grid h-11 w-11 place-items-center rounded-xl ${featured ? 'bg-white/10 text-white' : 'bg-primary-light text-primary'}`}>
                                            <Icon name="PaperPlaneTilt" size={22} />
                                        </span>
                                        <h3 className={`mt-5 text-lg font-semibold ${featured ? 'text-white' : ''}`}>{item.name}</h3>
                                        <div className="mt-3 flex items-end gap-1">
                                            <span className="text-4xl font-bold tracking-tight">{Number(item.price).toLocaleString()}</span>
                                            <span className={`mb-1 text-sm font-medium ${featured ? 'text-white/60' : 'text-muted'}`}>TZS</span>
                                        </div>
                                        <p className={`mt-1 text-sm ${featured ? 'text-white/60' : 'text-muted'}`}>
                                            {Number(item.credits).toLocaleString()} SMS credits
                                        </p>

                                        <div className={`my-6 h-px w-full ${featured ? 'bg-white/15' : 'bg-border'}`} />

                                        <ul className="mb-7 flex-1 space-y-3 text-sm">
                                            {['Instant credit top-up', 'Track balance in your wallet', 'Use with all SMS campaigns'].map((feature) => (
                                                <li key={feature} className={`flex items-start gap-2 ${featured ? 'text-white/75' : 'text-muted'}`}>
                                                    <Icon name="Check" size={15} className="mt-0.5 shrink-0 text-primary" />
                                                    {feature}
                                                </li>
                                            ))}
                                        </ul>

                                        {canRegister && (
                                            <Link
                                                href={route('register')}
                                                className={`w-full rounded-xl px-5 py-3 text-center text-sm font-semibold transition ${
                                                    featured
                                                        ? 'bg-primary text-white hover:bg-primary-dark'
                                                        : 'border border-border bg-card text-ink hover:border-primary hover:text-primary'
                                                }`}
                                            >
                                                Get started
                                            </Link>
                                        )}
                                    </article>
                                );
                            })}
                            {(packages ?? []).length === 0 && <p className="col-span-full text-center text-sm text-muted">No packages available yet.</p>}
                        </div>
                    </div>
                </section>

                {/* Developers */}
                <section id="developers" className="relative overflow-hidden bg-navy py-20 text-white sm:py-24">
                    <div className="pointer-events-none absolute inset-0 pingo-dots opacity-40" aria-hidden="true" />
                    <div className="pointer-events-none absolute -left-32 bottom-0 h-96 w-96 rounded-full bg-primary/20 blur-3xl" aria-hidden="true" />
                    <div className="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-primary/10 blur-3xl" aria-hidden="true" />
                    <div className="ec-wrap relative grid items-center gap-14 lg:grid-cols-[0.92fr_1.08fr]">
                        <div>
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.2em] text-white ring-1 ring-white/15">
                                    <Icon name="Code" size={14} className="text-white" /> Developer API
                                </span>
                                <span className="rounded-full border border-primary/40 bg-primary/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-white/70">v1</span>
                            </div>
                            <h2 className="ec-display mt-6 text-3xl text-white sm:text-4xl">Send from your own app.</h2>
                            <p className="mt-5 max-w-lg text-base leading-8 text-white/60">
                                Create an API token, call the versioned REST API and send SMS to
                                local numbers, WhatsApp, OTP and voice in minutes.
                            </p>

                            <ol className="mt-9 space-y-6">
                                {[
                                    { step: '01', title: 'Create a token', desc: 'Generate a bearer token in your dashboard.' },
                                    { step: '02', title: 'Call the endpoint', desc: 'Send one message to one number or a whole list.' },
                                    { step: '03', title: 'Read the report', desc: 'Check delivery status through the same API.' },
                                ].map((item, index) => (
                                    <li key={item.step} className="relative flex gap-4">
                                        {index < 2 && <span className="absolute left-[19px] top-11 h-6 w-px bg-white/15" aria-hidden="true" />}
                                        <span className="relative grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-white/15 bg-white/5 text-xs font-bold text-white/70">{item.step}</span>
                                        <div className="pt-0.5">
                                            <p className="text-sm font-semibold text-white">{item.title}</p>
                                            <p className="mt-1 text-sm leading-6 text-white/50">{item.desc}</p>
                                        </div>
                                    </li>
                                ))}
                            </ol>

                            <div className="mt-8 flex flex-wrap gap-2">
                                {[
                                    { icon: 'Shield', label: 'Bearer token auth' },
                                    { icon: 'Phone', label: 'Local numbers' },
                                    { icon: 'Lightning', label: 'Instant requests' },
                                ].map((item) => (
                                    <span key={item.label} className="inline-flex items-center gap-2 rounded-full bg-white/5 px-3.5 py-2 text-xs font-medium text-white/70 ring-1 ring-white/10">
                                        <Icon name={item.icon} size={14} className="text-primary" />
                                        {item.label}
                                    </span>
                                ))}
                            </div>

                            <div className="mt-8 flex flex-wrap items-center gap-4">
                                <Link href={canLogin ? route('developer.index') : route('register')} className="ec-action !bg-primary">
                                    Open Developer API <Icon name="ArrowRight" size={16} />
                                </Link>
                                <span className="font-mono text-[11px] text-white/35">POST /messages · GET /balance</span>
                            </div>
                        </div>

                        <div className="relative">
                            <span className="absolute -top-3 right-6 z-10 rounded-full bg-primary px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-white shadow-lg shadow-primary/30">Ready to run</span>
                            <div className="overflow-hidden rounded-2xl bg-navy-darker shadow-2xl ring-1 ring-white/10">
                                <div className="flex items-center justify-between border-b border-white/10 px-5 py-3">
                                    <div className="flex gap-1.5">
                                        <span className="h-2.5 w-2.5 rounded-full bg-primary" />
                                        <span className="h-2.5 w-2.5 rounded-full bg-white/25" />
                                        <span className="h-2.5 w-2.5 rounded-full bg-white/15" />
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="rounded-md bg-white/5 px-2 py-0.5 font-mono text-[10px] uppercase tracking-widest text-white/40">cURL</span>
                                        <span className="text-[11px] font-medium text-white/40">send-sms.sh</span>
                                    </div>
                                </div>
                                <pre className="overflow-x-auto p-5 text-xs leading-6 text-white/80"><code>{`curl -X POST /api/v1/messages \\
  -H "Authorization: Bearer TOKEN" \\
  -H "Content-Type: application/json" \\
  -d '{
    "channel": "sms",
    "body": "Habari!",
    "recipients": ["0712345678"]
  }'`}</code></pre>
                                <div className="flex items-center gap-2 border-t border-white/10 bg-white/[0.02] px-5 py-3 text-[11px] text-white/45">
                                    <span className="grid h-4 w-4 place-items-center rounded-full bg-primary/20 text-primary"><Icon name="Check" size={10} /></span>
                                    200 OK · request accepted
                                </div>
                                <div className="flex items-center gap-2 border-t border-white/10 px-5 py-3 text-[11px] text-white/40">
                                    <span className="h-1.5 w-1.5 rounded-full bg-primary" />
                                    REST · versioned · JSON · 60 req/min
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* FAQ */}
                <section className="ec-wrap py-20 sm:py-24">
                    <div className="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
                        <div>
                            <span className="ec-kicker"><Icon name="Info" size={14} /> Questions</span>
                            <h2 className="ec-display mt-6 text-3xl sm:text-4xl">Good to know.</h2>
                            <p className="ec-lead mt-4">A few quick answers before you get started.</p>
                            <div className="mt-8 rounded-2xl border border-border bg-card p-5">
                                <Icon name="Envelope" size={22} className="text-primary" />
                                <p className="mt-4 text-sm font-semibold">Still have a question?</p>
                                <p className="mt-1 text-sm text-muted">Create an account and explore the platform — everything is in one place.</p>
                            </div>
                        </div>

                        <div className="table-card divide-y divide-border">
                            {faqs.map((faq, index) => (
                                <details key={faq.q} className="group px-6 py-5">
                                    <summary className="flex cursor-pointer list-none items-center gap-4">
                                        <span className="text-xs font-bold text-primary">0{index + 1}</span>
                                        <span className="flex-1 text-base font-semibold">{faq.q}</span>
                                        <span className="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-light text-primary">
                                            <Icon name="CaretDown" size={15} className="transition-transform group-open:rotate-180" />
                                        </span>
                                    </summary>
                                    <p className="ml-9 mt-3 max-w-2xl text-sm leading-6 text-muted">{faq.a}</p>
                                </details>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Final CTA */}
                <section className="bg-surface pb-20 sm:pb-24">
                    <div className="ec-wrap">
                        <div className="grid overflow-hidden rounded-[2rem] border border-border bg-card shadow-[0_24px_60px_-30px_rgba(32,39,52,0.3)] lg:grid-cols-2">
                            <div className="relative min-h-[280px]">
                                <img src={photos.phone} alt="Business owner using a smartphone" className="absolute inset-0 h-full w-full object-cover object-top" />
                                <div className="absolute bottom-5 left-5 rounded-xl bg-card/95 px-4 py-3 shadow-lg backdrop-blur">
                                    <p className="flex items-center gap-2 text-xs font-bold"><span className="h-2 w-2 rounded-full bg-primary" /> Campaign live</p>
                                    <p className="mt-1 text-[11px] text-muted">Messages going out now</p>
                                </div>
                            </div>
                            <div className="bg-navy p-8 text-white sm:p-12">
                                <span className="text-xs font-semibold uppercase tracking-[0.2em] text-white/50">Ready to start</span>
                                <h2 className="ec-display mt-4 text-3xl text-white sm:text-4xl">Ready to grow your business?</h2>
                                <p className="mt-5 max-w-md text-base leading-8 text-white/60">
                                    Create your Pingo account, choose a package and send your first bulk SMS campaign today.
                                </p>
                                {canRegister && (
                                    <Link href={route('register')} className="ec-action mt-8 !bg-primary">
                                        Create free account <Icon name="ArrowRight" size={16} />
                                    </Link>
                                )}
                                <div className="mt-8 flex flex-wrap gap-x-5 gap-y-2 text-xs text-white/50">
                                    <span className="flex items-center gap-2"><Icon name="Check" size={14} className="text-primary" /> No setup fees</span>
                                    <span className="flex items-center gap-2"><Icon name="Check" size={14} className="text-primary" /> Instant credits</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Footer */}
                <footer className="relative overflow-hidden border-t-4 border-primary bg-navy pt-14 text-white">
                    <div className="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-primary/10 blur-3xl" aria-hidden="true" />
                    <div className="ec-wrap relative grid gap-10 pb-12 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="grid h-10 w-10 place-items-center rounded-xl bg-primary text-white"><Icon name="ChatCircleDots" size={21} /></span>
                                <div>
                                    <p className="text-lg font-bold leading-tight">Pingo</p>
                                    <p className="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/40">Bulk SMS SaaS</p>
                                </div>
                            </div>
                            <p className="mt-5 max-w-xs text-sm leading-6 text-white/50">
                                Bulk SMS SaaS with WhatsApp, voice and OTP — built for growing businesses everywhere.
                            </p>
                            <div className="mt-6 flex gap-2">
                                {['Globe', 'Phone', 'Code'].map((icon) => (
                                    <span key={icon} className="grid h-9 w-9 place-items-center rounded-lg bg-white/5 text-white/60 ring-1 ring-white/10">
                                        <Icon name={icon} size={16} />
                                    </span>
                                ))}
                            </div>
                        </div>
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-white/40">Product</p>
                            <div className="mt-5 space-y-3 text-sm text-white/60">
                                <a href="#platform" className="block transition hover:text-primary">Platform</a>
                                <a href="#channels" className="block transition hover:text-primary">Channels</a>
                                <a href="#packages" className="block transition hover:text-primary">Packages</a>
                            </div>
                        </div>
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-white/40">Developers</p>
                            <div className="mt-5 space-y-3 text-sm text-white/60">
                                <a href="#developers" className="block transition hover:text-primary">API reference</a>
                                {canLogin && <Link href={route('developer.index')} className="block transition hover:text-primary">API tokens</Link>}
                            </div>
                        </div>
                        <div>
                            <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-white/40">Account</p>
                            <div className="mt-5 space-y-3 text-sm text-white/60">
                                {canLogin && <Link href={route('login')} className="block transition hover:text-primary">Log in</Link>}
                                {canRegister && <Link href={route('register')} className="block transition hover:text-primary">Get started</Link>}
                            </div>
                        </div>
                    </div>
                    <div className="border-t border-white/10">
                        <div className="ec-wrap flex flex-wrap items-center justify-between gap-4 py-6 text-xs text-white/40">
                            <span>© {new Date().getFullYear()} Pingo. All rights reserved.</span>
                            <span className="rounded-full bg-white/5 px-3 py-1.5 font-semibold text-white/60 ring-1 ring-white/10">Built for business</span>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
