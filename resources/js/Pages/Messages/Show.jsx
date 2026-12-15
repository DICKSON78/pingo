import TableIcon from '@/Components/TableIcon';
import PillTabs from '@/Components/PillTabs';
import Icon from '@/Components/Icon';
import Pagination from '@/Components/Pagination';
import SmsStatusBadge from '@/Components/SmsStatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

function formatTime(value) {
    return value ? new Date(value).toLocaleString() : null;
}

export default function MessageShow({ message, recipients, statuses, statusFilter }) {
    const filterBy = (status) => {
        router.get(route('messages.show', message.id), status ? { status } : {}, { preserveScroll: true, preserveState: true, only: ['recipients', 'statusFilter'] });
    };

    return (
        <AuthenticatedLayout>
            <Head title={`Campaign #${message.id}`} />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile">
                        <Icon name="ChatCenteredDots" size={20} />
                    </span>
                    <div className="min-w-0">
                        <h1 className="page-title">Campaign details</h1>
                        <p className="page-subtitle">
                            Created {new Date(message.created_at).toLocaleString()}
                        </p>
                    </div>
                    <div className="page-header-actions">
                        <Link href={route('messages.index')} className="btn-outline">
                            <Icon name="ArrowLeft" size={16} />
                            Back to campaigns
                        </Link>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile">
                                <Icon name="FileText" size={18} />
                            </span>
                            Message
                        </h3>
                        <SmsStatusBadge status={message.status} />
                    </div>
                    <p className="whitespace-pre-wrap text-ink">{message.body}</p>
                    <div className="mt-5 grid gap-3 border-t border-border pt-5 sm:grid-cols-3 lg:grid-cols-6">
                        <div className="view-tile">
                            <p className="view-tile-label">Recipients</p>
                            <p className="view-tile-value">{message.recipient_count.toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Sent</p>
                            <p className="view-tile-value">{message.sent_count.toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Delivered</p>
                            <p className="view-tile-value">{(message.delivered_count ?? 0).toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Undelivered</p>
                            <p className="view-tile-value">{(message.undelivered_count ?? 0).toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Failed</p>
                            <p className="view-tile-value">{message.failed_count.toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Credits used</p>
                            <p className="view-tile-value">{message.credits_used.toLocaleString()}</p>
                        </div>
                    </div>
                    {message.segment_count > 1 && (
                        <p className="form-hint mt-3">
                            Sent in {message.segment_count} parts, {message.credits_per_recipient} credits per recipient.
                        </p>
                    )}
                </section>

                <section className="re-table-wrap">
                    <div className="card-header px-5 pt-5">
                        <h3 className="card-title">
                            <span className="icon-tile">
                                <Icon name="ListChecks" size={18} />
                            </span>
                            Delivery report
                        </h3>
                        <span className="text-xs text-muted">{recipients.total.toLocaleString()} records</span>
                    </div>
                    <div className="px-5 pb-4">
                        <PillTabs
                            label="Filter by status"
                            value={statusFilter ?? null}
                            onChange={filterBy}
                            items={[
                                { value: null, label: 'All', count: statuses.reduce((total, item) => total + item.count, 0) },
                                ...statuses
                                    .filter((item) => item.count > 0 || item.value === statusFilter)
                                    .map((item) => ({ value: item.value, label: item.label, count: item.count })),
                            ]}
                        />
                    </div>
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Phone number" /><span>Phone number</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Reason" /><span>Reason</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Sent at" /><span>Sent at</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Delivered at" /><span>Last update</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {recipients.data.map((recipient) => (
                                    <tr key={recipient.id}>
                                        <td className="font-medium">{recipient.phone_number}</td>
                                        <td><SmsStatusBadge status={recipient.status} label={recipient.status_label} /></td>
                                        <td className="max-w-xs text-xs text-muted">{recipient.error ?? ''}</td>
                                        <td className="text-muted">{formatTime(recipient.sent_at) ?? 'Not sent'}</td>
                                        <td className="text-muted">
                                            {formatTime(recipient.delivered_at) ?? formatTime(recipient.status_updated_at) ?? ''}
                                        </td>
                                    </tr>
                                ))}
                                {recipients.data.length === 0 && (
                                    <tr>
                                        <td colSpan="5">
                                            <div className="table-empty">
                                                <Icon name="ListChecks" size={28} className="table-empty-icon" />
                                                <p className="table-empty-message">No recipients found.</p>
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={recipients.links} />
                </section>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
