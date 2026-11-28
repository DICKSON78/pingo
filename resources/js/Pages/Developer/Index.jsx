import DataTable from '@/Components/DataTable';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const endpoints = [
    { method: 'GET', path: '/me', desc: 'Your account details and credit balance' },
    { method: 'GET', path: '/balance', desc: 'Current SMS credit balance' },
    { method: 'POST', path: '/messages', desc: 'Send SMS or WhatsApp template campaign' },
    { method: 'GET', path: '/messages', desc: 'List campaigns (paginated)' },
    { method: 'GET', path: '/messages/{id}', desc: 'Campaign with per-recipient delivery report' },
    { method: 'POST', path: '/otp/send', desc: 'Send a one-time passcode (SMS or WhatsApp)' },
    { method: 'POST', path: '/otp/verify', desc: 'Verify a 6-digit passcode' },
    { method: 'GET', path: '/contacts', desc: 'List contacts (paginated)' },
    { method: 'POST', path: '/contacts', desc: 'Create a contact' },
    { method: 'POST', path: '/voice/callouts', desc: 'Start a voice broadcast' },
    { method: 'GET', path: '/credits/transactions', desc: 'Credit transaction history' },
];

export default function DeveloperIndex({ tokens, newToken, baseUrl }) {
    const form = useForm({ name: '' });
    const [copied, setCopied] = useState(false);

    const submit = (event) => {
        event.preventDefault();
        form.post(route('developer.tokens.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const columns = [
        {
            label: 'Name',
            render: (token) => <span className="font-medium">{token.name}</span>,
        },
        {
            label: 'Created',
            className: 'text-muted',
            render: (token) => new Date(token.created_at).toLocaleString(),
        },
        {
            label: 'Last used',
            className: 'text-muted',
            render: (token) => (token.last_used_at ? new Date(token.last_used_at).toLocaleString() : 'Never'),
        },
        {
            label: 'Actions',
            className: 'text-right',
            render: (token) => (
                <button
                    type="button"
                    className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10"
                    title="Revoke token"
                    onClick={() => {
                        if (window.confirm(`Revoke token "${token.name}"?`)) {
                            router.delete(route('developer.tokens.destroy', token.id), { preserveScroll: true });
                        }
                    }}
                >
                    <Icon name="Tray" size={14} />
                </button>
            ),
        },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Developer API" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Code" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Developer API</h1>
                        <p className="page-subtitle">Send messages and manage your account programmatically.</p>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile amber"><Icon name="Plus" size={18} /></span> Create API token</h3>
                    </div>
                    <form onSubmit={submit} className="flex flex-wrap items-end gap-3">
                        <div className="form-field flex-1">
                            <InputLabel htmlFor="token_name" value="Token name" />
                            <TextInput id="token_name" className="block w-full" placeholder="Production server" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                            <InputError message={form.errors.name} />
                        </div>
                        <PrimaryButton type="submit" disabled={form.processing}>Create token</PrimaryButton>
                    </form>

                    {newToken && (
                        <div className="notice success mt-5">
                            <Icon name="Check" size={16} />
                            <div className="min-w-0 flex-1">
                                <p className="text-xs text-muted">Copy this token now — it will not be shown again.</p>
                                <code className="mt-1 block break-all text-xs">{newToken}</code>
                            </div>
                            <button
                                type="button"
                                className="btn-outline btn-xs"
                                onClick={() => {
                                    navigator.clipboard?.writeText(newToken);
                                    setCopied(true);
                                }}
                            >
                                {copied ? 'Copied' : 'Copy'}
                            </button>
                        </div>
                    )}
                </section>

                <DataTable
                    title="API tokens"
                    count={tokens.length}
                    columns={columns}
                    rows={tokens}
                    emptyMessage="No API tokens yet"
                    emptyIcon="Code"
                />

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile"><Icon name="Code" size={18} /></span> API reference</h3>
                    </div>
                    <p className="pocket-copy">Base URL: <code className="rounded bg-tint px-2 py-1">{baseUrl}</code></p>
                    <p className="form-hint mt-2">Authenticate every request with <code>Authorization: Bearer YOUR_TOKEN</code> and <code>Accept: application/json</code>.</p>

                    <pre className="mt-4 overflow-x-auto rounded-inner bg-tint p-4 text-xs leading-6 text-ink">{`curl -X POST ${baseUrl}/messages \\
  -H "Authorization: Bearer YOUR_TOKEN" \\
  -H "Accept: application/json" \\
  -H "Content-Type: application/json" \\
  -d '{
    "channel": "sms",
    "sender_name": "PINGO",
    "body": "Habari, ujumbe wako uko tayari.",
    "recipients": ["0712345678", "0755123456"]
  }'`}</pre>

                    <div className="re-table-wrap mt-5">
                        <div className="overflow-x-auto">
                            <table className="re-table">
                                <thead>
                                    <tr>
                                        <th><span className="table-col"><Icon name="Info" size={14} className="table-icon" /><span>Method</span></span></th>
                                        <th><span className="table-col"><Icon name="Code" size={14} className="table-icon" /><span>Endpoint</span></span></th>
                                        <th><span className="table-col"><Icon name="FileText" size={14} className="table-icon" /><span>Description</span></span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {endpoints.map((endpoint) => (
                                        <tr key={endpoint.path + endpoint.method}>
                                            <td><span className="badge badge-primary">{endpoint.method}</span></td>
                                            <td><code>{endpoint.path}</code></td>
                                            <td className="text-muted">{endpoint.desc}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
