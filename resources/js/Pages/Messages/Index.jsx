import DataTable from '@/Components/DataTable';
import { useConfirm } from '@/Components/ConfirmDialog';
import Icon from '@/Components/Icon';
import SmsStatusBadge from '@/Components/SmsStatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function MessagesIndex({ messages }) {
    const confirm = useConfirm();
    const deleteMessage = async (message) => {
        if (await confirm({ title: 'Delete this campaign?', message: 'The campaign and its delivery records are removed. This cannot be undone.', confirmLabel: 'Delete campaign' })) {
            router.delete(route('messages.destroy', message.id));
        }
    };

    const columns = [
        {
            label: 'Message',
            className: 'max-w-xs',
            render: (message) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium">{message.body}</span>
                    {message.scheduled_at && (
                        <span className="mt-1 block text-xs text-primary-dark">
                            Scheduled: {new Date(message.scheduled_at).toLocaleString()}
                        </span>
                    )}
                </span>
            ),
        },
        {
            label: 'Status',
            render: (message) => (
                <span className="flex flex-wrap gap-2">
                    <SmsStatusBadge status={message.status} />
                    <span className="badge badge-info">{message.channel ?? 'sms'}</span>
                </span>
            ),
        },
        { label: 'Recipients', key: 'recipient_count' },
        {
            label: 'Results',
            render: (message) => (
                <span className="text-sm">
                    <span className="font-semibold text-primary-dark">{message.sent_count.toLocaleString()} sent</span>
                    {message.delivered_count > 0 && (
                        <span className="text-muted">, {message.delivered_count.toLocaleString()} delivered</span>
                    )}
                    {message.undelivered_count > 0 && (
                        <span className="text-muted">, {message.undelivered_count.toLocaleString()} undelivered</span>
                    )}
                    {message.failed_count > 0 && (
                        <span className="font-semibold text-danger">, {message.failed_count.toLocaleString()} failed</span>
                    )}
                </span>
            ),
        },
        {
            label: 'Created',
            className: 'text-muted',
            render: (message) => new Date(message.created_at).toLocaleString(),
        },
        {
            label: 'Actions',
            className: 'text-right',
            render: (message) => (
                <span className="flex items-center justify-end gap-1">
                    <Link
                        href={route('messages.show', message.id)}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light"
                        title="View campaign"
                    >
                        <Icon name="Eye" size={14} />
                    </Link>
                    <button
                        type="button"
                        onClick={() => deleteMessage(message)}
                        className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10"
                        title="Delete campaign"
                    >
                        <Icon name="Tray" size={14} />
                    </button>
                </span>
            ),
        },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Campaigns" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="ChatCircleDots" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Campaigns</h1>
                        <p className="page-subtitle">Track every bulk message you have sent.</p>
                    </div>
                    <div className="page-header-actions">
                        <Link href={route('messages.create')} className="btn-primary">
                            <Icon name="PaperPlaneTilt" size={16} />
                            Compose SMS
                        </Link>
                    </div>
                </div>

                <DataTable
                    title="Campaigns"
                    count={messages.total}
                    columns={columns}
                    rows={messages.data}
                    links={messages.links}
                    emptyMessage="No campaigns yet"
                    emptyIcon="ChatCircleDots"
                    emptyAction={
                        <Link href={route('messages.create')} className="btn-primary btn-xs table-empty-action">
                            Compose your first message
                        </Link>
                    }
                />

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
