import Icon from '@/Components/Icon';
import SmsStatusBadge from '@/Components/SmsStatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Dashboard({ stats, recentMessages, recentTransactions, isAdmin, capitalInvested }) {
    const tiles = [
        { label: 'Available Credits', value: stats.credits, icon: 'Wallet', tone: 'primary', footer: <>SMS balance for your campaigns</> },
        { label: 'Contacts', value: stats.contacts, icon: 'AddressBook', tone: 'info', footer: <>Saved message recipients</> },
        { label: 'Contact Lists', value: stats.contactLists, icon: 'UsersThree', tone: 'violet', footer: <>Groups for bulk campaigns</> },
        { label: 'Campaigns', value: stats.messages, icon: 'ChatCircleDots', tone: 'info', footer: <>All messages created</> },
        { label: 'Messages Sent', value: stats.sentMessages, icon: 'PaperPlaneTilt', tone: 'success', footer: <>Successfully delivered</> },
        ...(isAdmin
            ? [{ label: 'Capital Invested', value: Number(capitalInvested ?? 0).toLocaleString(), icon: 'Wallet', tone: 'warning', footer: <>Money you put into the business</> }]
            : []),
    ];

    const quickActions = [
        { label: 'Compose SMS', desc: 'Send a new bulk campaign', to: 'messages.create', icon: 'PaperPlaneTilt', tone: 'primary' },
        { label: 'Contacts', desc: 'Manage your recipients', to: 'contacts.index', icon: 'AddressBook', tone: 'info' },
        { label: 'Templates', desc: 'Reuse saved messages', to: 'templates.index', icon: 'FileText', tone: 'violet' },
        { label: 'Credit History', desc: 'Review your top-ups', to: 'transactions.index', icon: 'Wallet', tone: 'warning' },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile">
                        <Icon name="SquaresFour" size={20} />
                    </span>
                    <div className="min-w-0">
                        <h1 className="page-title">Dashboard</h1>
                        <p className="page-subtitle">
                            Here's what's happening with your SMS account today.
                        </p>
                    </div>
                    <div className="page-header-actions">
                        <Link href={route('messages.create')} className="btn-primary">
                            <Icon name="PaperPlaneTilt" size={16} />
                            Compose SMS
                        </Link>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-4 md:gap-5 sm:grid-cols-2 xl:grid-cols-5">
                    {tiles.map((tile) => (
                        <div key={tile.label} className={`stat-card tone-${tile.tone}`}>
                            <div className="min-w-0 flex-1">
                                <p className="stat-label truncate">{tile.label}</p>
                                <p className="stat-value">{tile.value}</p>
                                <div className="stat-footer">{tile.footer}</div>
                            </div>
                            <div className="stat-icon">
                                <Icon name={tile.icon} size={22} />
                            </div>
                        </div>
                    ))}
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile amber">
                                <Icon name="Lightning" size={18} />
                            </span>
                            Quick Actions
                        </h3>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {quickActions.map((action) => (
                            <Link
                                key={action.to}
                                href={route(action.to)}
                                className={`quick-action-card tone-${action.tone}`}
                            >
                                <div className="flex items-center gap-3">
                                    <span className="quick-action-badge">
                                        <Icon name={action.icon} size={22} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="quick-action-title">{action.label}</span>
                                        <span className="quick-action-desc">{action.desc}</span>
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>

                <div className="grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section className="card">
                        <div className="card-header">
                            <h3 className="card-title">
                                <span className="icon-tile">
                                    <Icon name="ChatCircleDots" size={18} />
                                </span>
                                Recent campaigns
                            </h3>
                            <Link href={route('messages.index')} className="text-xs font-semibold text-primary-dark hover:underline">
                                View all
                            </Link>
                        </div>
                        {recentMessages.length === 0 ? (
                            <div className="table-empty">
                                <Icon name="ChatCircleDots" size={28} className="table-empty-icon" />
                                <p className="table-empty-message">No campaigns yet.</p>
                                <Link href={route('messages.create')} className="btn-primary btn-xs table-empty-action">
                                    Compose your first message
                                </Link>
                            </div>
                        ) : (
                            <ul className="divide-y divide-border">
                                {recentMessages.map((message) => (
                                    <li key={message.id} className="flex items-start justify-between gap-4 py-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-ink">{message.body}</p>
                                            <p className="mt-1 text-xs text-muted">
                                                {message.recipient_count} recipient(s) ·{' '}
                                                {new Date(message.created_at).toLocaleString()}
                                            </p>
                                        </div>
                                        <SmsStatusBadge status={message.status} />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="card">
                        <div className="card-header">
                            <h3 className="card-title">
                                <span className="icon-tile">
                                    <Icon name="Wallet" size={18} />
                                </span>
                                Credit activity
                            </h3>
                            <Link href={route('transactions.index')} className="text-xs font-semibold text-primary-dark hover:underline">
                                View all
                            </Link>
                        </div>
                        {recentTransactions.length === 0 ? (
                            <div className="table-empty">
                                <Icon name="Wallet" size={28} className="table-empty-icon" />
                                <p className="table-empty-message">No credit activity yet.</p>
                            </div>
                        ) : (
                            <ul className="divide-y divide-border">
                                {recentTransactions.map((transaction) => (
                                    <li key={transaction.id} className="flex items-center justify-between gap-4 py-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-ink">{transaction.description}</p>
                                            <p className="mt-1 text-xs text-muted">Balance: {transaction.balance_after}</p>
                                        </div>
                                        <span className={`text-sm font-semibold ${
                                            transaction.amount > 0 ? 'text-primary-dark' : 'text-danger'
                                        }`}>
                                            {transaction.amount > 0 ? '+' : ''}{transaction.amount}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>

                {isAdmin && (
                    <div className="notice">
                        <Icon name="GearSix" size={18} />
                        <span>You are signed in as an administrator.</span>
                        <Link href={route('admin.users.index')} className="font-semibold text-primary-dark hover:underline">
                            Manage customer credits
                        </Link>
                    </div>
                )}

                <p className="pt-2 text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
