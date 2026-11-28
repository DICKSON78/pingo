import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import Pagination from '@/Components/Pagination';
import SmsStatusBadge from '@/Components/SmsStatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function MessageShow({ message, recipients }) {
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
                    <div className="mt-5 grid gap-3 border-t border-border pt-5 sm:grid-cols-4">
                        <div className="view-tile">
                            <p className="view-tile-label">Recipients</p>
                            <p className="view-tile-value">{message.recipient_count}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Delivered</p>
                            <p className="view-tile-value">{message.sent_count}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Failed</p>
                            <p className="view-tile-value">{message.failed_count}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Credits used</p>
                            <p className="view-tile-value">{message.credits_used}</p>
                        </div>
                    </div>
                </section>

                <section className="re-table-wrap">
                    <div className="card-header px-5 pt-5">
                        <h3 className="card-title">
                            <span className="icon-tile">
                                <Icon name="ListChecks" size={18} />
                            </span>
                            Delivery report
                        </h3>
                        <span className="text-xs text-muted">{recipients.total} records</span>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Phone number" /><span>Phone number</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Gateway ID" /><span>Gateway ID</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Error" /><span>Error</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Sent at" /><span>Sent at</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {recipients.data.map((recipient) => (
                                    <tr key={recipient.id}>
                                        <td className="font-medium">{recipient.phone_number}</td>
                                        <td><SmsStatusBadge status={recipient.status} /></td>
                                        <td className="text-xs text-muted">{recipient.gateway_message_id ?? '—'}</td>
                                        <td className="text-xs text-danger">{recipient.error ?? '—'}</td>
                                        <td className="text-muted">
                                            {recipient.sent_at ? new Date(recipient.sent_at).toLocaleString() : '—'}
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
