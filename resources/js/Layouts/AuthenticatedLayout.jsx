import ApplicationLogo from '@/Components/ApplicationLogo';
import FlashMessage from '@/Components/FlashMessage';
import Icon from '@/Components/Icon';
import { Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

const navGroups = [
    {
        label: 'Overview',
        items: [{ path: 'dashboard', label: 'Dashboard', icon: 'SquaresFour' }],
    },
    {
        label: 'Contacts',
        items: [
            { path: 'contacts.index', label: 'Contacts', icon: 'AddressBook' },
            { path: 'contact-lists.index', label: 'Contact Lists', icon: 'UsersThree' },
        ],
    },
    {
        label: 'Messaging',
        items: [
            { path: 'messages.create', label: 'Compose SMS', icon: 'PaperPlaneTilt' },
            { path: 'messages.index', label: 'Campaigns', icon: 'ChatCircleDots' },
            { path: 'templates.index', label: 'Templates', icon: 'FileText' },
        ],
    },
    {
        label: 'Channels',
        items: [
            { path: 'otp.index', label: 'OTP', icon: 'Shield' },
            { path: 'voice.callouts.index', label: 'Voice Call-outs', icon: 'Phone' },
            { path: 'voice.otp.index', label: 'Voice OTP', icon: 'Phone' },
            { path: 'voice.opt-outs.index', label: 'Voice Opt-outs', icon: 'Shield' },
            { path: 'voice.call-log.index', label: 'Call Log', icon: 'Clock' },
        ],
    },
    {
        label: 'Account',
        items: [
            { path: 'transactions.index', label: 'Credits', icon: 'Wallet' },
            { path: 'developer.index', label: 'Developer API', icon: 'Code' },
            { path: 'profile.edit', label: 'Profile', icon: 'GearSix' },
        ],
    },
];

const ACTIVITY_KEY = 'pingo:last-activity';
const LOGOUT_KEY = 'pingo:logged-out';

export default function AuthenticatedLayout({ children }) {
    const { auth, idleTimeoutSeconds } = usePage().props;
    const user = auth.user;
    const idleLimitMs = Math.max(1, Number(idleTimeoutSeconds) || 300) * 1000;

    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [collapsedGroups, setCollapsedGroups] = useState({});
    const [userMenuOpen, setUserMenuOpen] = useState(false);
    const [notificationsOpen, setNotificationsOpen] = useState(false);
    const [now, setNow] = useState(new Date());

    const desktopSidebarRef = useRef(null);
    const mobileSidebarRef = useRef(null);
    const loggingOutRef = useRef(false);

    const logout = useCallback(() => {
        if (loggingOutRef.current) {
            return;
        }

        loggingOutRef.current = true;
        router.post(route('logout'), {}, {
            onSuccess: () => {
                try {
                    localStorage.setItem(LOGOUT_KEY, String(Date.now()));
                } catch {
                    // Storage may be unavailable in private browsing.
                }
                window.location.replace(route('login'));
            },
        });
    }, []);

    useEffect(() => {
        const timer = setInterval(() => setNow(new Date()), 1000);
        return () => clearInterval(timer);
    }, []);

    useEffect(() => {
        let lastActivity = Date.now();
        let lastStoredActivity = 0;

        const markActivity = () => {
            lastActivity = Date.now();

            if (lastActivity - lastStoredActivity < 5000) {
                return;
            }

            lastStoredActivity = lastActivity;
            try {
                localStorage.setItem(ACTIVITY_KEY, String(lastActivity));
            } catch {
                // Storage may be unavailable in private browsing.
            }
        };

        const onStorage = (event) => {
            if (event.key === LOGOUT_KEY) {
                window.location.replace(route('login'));
            }

            if (event.key === ACTIVITY_KEY) {
                const value = Number(event.newValue);
                if (Number.isFinite(value)) {
                    lastActivity = value;
                }
            }
        };

        const activityEvents = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart', 'pointerdown'];
        activityEvents.forEach((eventName) => window.addEventListener(eventName, markActivity, { passive: true }));
        window.addEventListener('storage', onStorage);

        const timer = window.setInterval(() => {
            if (Date.now() - lastActivity >= idleLimitMs) {
                logout();
            }
        }, 5000);

        return () => {
            activityEvents.forEach((eventName) => window.removeEventListener(eventName, markActivity));
            window.removeEventListener('storage', onStorage);
            window.clearInterval(timer);
        };
    }, [idleLimitMs, logout]);

    useEffect(() => {
        setUserMenuOpen(false);
        setNotificationsOpen(false);
        setSidebarOpen(false);
    }, [usePage().url]);

    const isActive = (path) => route().current(path);

    useEffect(() => {
        navGroups.forEach((group, index) => {
            if (group.items.some((item) => isActive(item.path))) {
                setCollapsedGroups((previous) => ({ ...previous, [index]: false }));
            }
        });
    }, [usePage().url]);

    useEffect(() => {
        const frame = requestAnimationFrame(() => {
            [desktopSidebarRef.current, mobileSidebarRef.current].forEach((sidebar) => {
                if (!sidebar) {
                    return;
                }
                const nav = sidebar.querySelector('nav');
                const activeLink = sidebar.querySelector('[data-active="true"]');
                if (!nav || !activeLink || nav.clientHeight === 0) {
                    return;
                }
                const navRect = nav.getBoundingClientRect();
                const linkRect = activeLink.getBoundingClientRect();
                const edge = 12;
                if (linkRect.top >= navRect.top + edge && linkRect.bottom <= navRect.bottom - edge) {
                    return;
                }
                const target =
                    nav.scrollTop + linkRect.top - navRect.top - (navRect.height - linkRect.height) / 2;
                nav.scrollTo({ top: Math.max(0, target), behavior: 'smooth' });
            });
        });
        return () => cancelAnimationFrame(frame);
    }, [usePage().url, collapsedGroups, sidebarOpen]);

    const initials = (user.name ?? 'P')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

    const roleLabel = user.is_admin ? 'Administrator' : 'Customer';

    const groups = [
        ...navGroups,
        ...(user.is_admin
            ? [{
                label: 'Business',
                items: [
                    { path: 'admin.sender-names.index', label: 'Sender Names', icon: 'Tag' },
                    { path: 'admin.whatsapp-templates.index', label: 'WA Templates', icon: 'ChatCenteredDots' },
                    { path: 'admin.packages.index', label: 'SMS Packages', icon: 'Tag' },
                    { path: 'admin.capital.index', label: 'Capital', icon: 'Wallet' },
                    { path: 'admin.users.index', label: 'Customers', icon: 'UsersThree' },
                ],
            }]
            : []),
    ];

    const currentLabel = groups
        .flatMap((group) => group.items)
        .find((item) => isActive(item.path))?.label ?? 'Dashboard';

    const toggleGroup = (index) =>
        setCollapsedGroups((previous) => ({ ...previous, [index]: !previous[index] }));

    const renderSidebar = (mobile = false) => (
        <>
            <div className="sidebar-brand">
                <Link href={route('dashboard')} className="sidebar-brand-link" onClick={() => mobile && setSidebarOpen(false)}>
                    <span className="sidebar-brand-mark">
                        <ApplicationLogo className="h-6 w-auto fill-current text-white" />
                    </span>
                    <span>
                        <span className="sidebar-brand-title">Pingo</span>
                        <span className="sidebar-brand-subtitle">Bulk SMS Platform</span>
                    </span>
                </Link>
                <button
                    type="button"
                    onClick={() => setSidebarOpen(false)}
                    className={`${mobile ? '' : 'hidden'} text-white/60 hover:text-white md:hidden`}
                    aria-label="Close menu"
                >
                    <Icon name="X" size={20} />
                </button>
            </div>

            <nav className="sidebar-nav sidebar-scroll">
                <div className="space-y-0.5">
                    {groups.map((group, index) => (
                        <div key={group.label}>
                            <button type="button" onClick={() => toggleGroup(index)} className="sidebar-group-label">
                                <span>{group.label}</span>
                                <Icon
                                    name="CaretRight"
                                    size={10}
                                    className={`transition-transform duration-200 ${collapsedGroups[index] ? '' : 'rotate-90'}`}
                                />
                            </button>
                            <div
                                className={`space-y-0.5 overflow-hidden transition-all duration-200 ${
                                    collapsedGroups[index] ? 'max-h-0 opacity-0' : 'max-h-[500px] opacity-100'
                                }`}
                            >
                                {group.items.map((item) => {
                                    const active = isActive(item.path);
                                    return (
                                        <Link
                                            key={item.path}
                                            href={route(item.path)}
                                            data-active={active ? 'true' : undefined}
                                            onClick={() => mobile && setSidebarOpen(false)}
                                            className="sidebar-item"
                                        >
                                            <Icon name={item.icon} size={20} className="shrink-0" />
                                            <span>{item.label}</span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
            </nav>

            <div className="sidebar-footer">
                <div className="sidebar-user">
                    <span className="sidebar-avatar">{initials}</span>
                    <div className="min-w-0 flex-1">
                        <p className="sidebar-user-name">{user.name}</p>
                        <p className="sidebar-user-role">{roleLabel}</p>
                    </div>
                    <button
                        type="button"
                        onClick={logout}
                        className="text-white/60 hover:text-white"
                        aria-label="Log out"
                    >
                        <Icon name="SignOut" size={18} />
                    </button>
                </div>
            </div>
        </>
    );

    return (
        <div className="app-shell">
            <div
                ref={mobileSidebarRef}
                className={`fixed inset-y-0 left-0 z-50 flex w-[272px] sidebar-panel transition-transform duration-200 md:hidden ${
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full'
                }`}
            >
                {renderSidebar(true)}
            </div>
            {sidebarOpen && (
                <div
                    className="fixed inset-0 z-40 bg-slate-950/50 md:hidden"
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            <aside ref={desktopSidebarRef} className="relative hidden h-full shrink-0 md:flex sidebar-panel">
                {renderSidebar()}
            </aside>

            <div className="main-column flex flex-1 flex-col overflow-hidden">
                <header className="topbar">
                    <div className="topbar-left">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            className="text-white/80 hover:text-white md:hidden"
                            aria-label="Open menu"
                        >
                            <Icon name="List" size={22} />
                        </button>
                        <span className="announcement-pill">
                            <span className="announcement-badge">Live</span>
                            <span className="hidden lg:inline">Bulk SMS campaigns are ready</span>
                            <Link href={route('messages.create')}>Compose</Link>
                        </span>
                        <span className="topbar-divider hidden xl:block" />
                        <span className="topbar-meta hidden xl:inline-flex">
                            <Icon name="CalendarBlank" size={16} />
                            <strong>{now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</strong>
                        </span>
                        <span className="topbar-meta hidden xl:inline-flex">
                            <Icon name="Clock" size={16} />
                            <strong>{now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</strong>
                        </span>
                        <span className="text-sm font-semibold text-white sm:hidden">{currentLabel}</span>
                    </div>

                    <div className="topbar-right">
                        <Link href={route('messages.create')} className="topbar-quick hidden sm:inline-flex">
                            <Icon name="Lightning" size={16} />
                            Quick SMS
                        </Link>
                        <Link href={route('transactions.index')} className="announcement-pill hidden lg:inline-flex">
                            <Icon name="Wallet" size={14} />
                            <strong className="text-white">{user.credits} credits</strong>
                        </Link>
                        <div className="dropdown-anchor">
                            <button
                                type="button"
                                onClick={() => {
                                    setNotificationsOpen((open) => !open);
                                    setUserMenuOpen(false);
                                }}
                                className="relative icon-circle"
                                aria-label="Notifications"
                                aria-expanded={notificationsOpen}
                            >
                                <Icon name="Bell" size={20} />
                                <span className="notification-badge" />
                            </button>
                            {notificationsOpen && (
                                <div className="dropdown-panel notification-panel">
                                    <div className="notification-header">
                                        <h3 className="notification-title">Notifications</h3>
                                    </div>
                                    <div className="notification-list">
                                        <div className="notification-empty">You're all caught up.</div>
                                    </div>
                                </div>
                            )}
                        </div>
                        <div className="dropdown-anchor">
                            <button
                                type="button"
                                onClick={() => {
                                    setUserMenuOpen((open) => !open);
                                    setNotificationsOpen(false);
                                }}
                                className="profile-chip"
                                aria-expanded={userMenuOpen}
                            >
                                <span className="profile-avatar">{initials}</span>
                                <span className="profile-name">{user.name}</span>
                                <Icon name="CaretDown" size={12} className="text-white/70" />
                            </button>
                            {userMenuOpen && (
                                <div className="dropdown-panel">
                                    <div className="dropdown-header">
                                        <span className="dropdown-avatar">{initials}</span>
                                        <div className="min-w-0">
                                            <p className="dropdown-name truncate">{user.name}</p>
                                            <p className="dropdown-email truncate">{user.email}</p>
                                            <p className="mt-1 text-xs font-semibold text-primary">{user.credits} SMS credits</p>
                                        </div>
                                    </div>
                                    <div className="dropdown-section">Account</div>
                                    <Link href={route('profile.edit')} className="dropdown-item">
                                        <Icon name="GearSix" size={18} />
                                        Profile
                                    </Link>
                                    <Link href={route('transactions.index')} className="dropdown-item">
                                        <Icon name="Wallet" size={18} />
                                        Credits
                                    </Link>
                                    <div className="dropdown-divider" />
                                    <button type="button" onClick={logout} className="dropdown-item">
                                        <Icon name="SignOut" size={18} />
                                        Sign out
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                <main className="content-area content-sheet">
                    <FlashMessage />
                    {children}
                </main>
            </div>
        </div>
    );
}
