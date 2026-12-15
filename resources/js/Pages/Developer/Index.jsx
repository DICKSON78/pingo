import Checkbox from '@/Components/Checkbox';
import { useConfirm } from '@/Components/ConfirmDialog';
import DataTable from '@/Components/DataTable';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PillTabs from '@/Components/PillTabs';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { endpointGroups, errorCodes, languages, requestSample, responseSample } from '@/lib/apiReference';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const formatDate = (value) => (value ? new Date(value).toLocaleString() : null);

const allEndpoints = endpointGroups.flatMap((group) => group.endpoints);

function tokenStatus(token) {
    if (token.is_expired) {
        return { label: 'Expired', className: 'badge-gray' };
    }

    if (token.rotated_at) {
        return { label: 'Replaced', className: 'badge-warning' };
    }

    return { label: 'Active', className: 'badge-success' };
}

function useCopy() {
    const [copiedKey, setCopiedKey] = useState(null);
    const timer = useRef(null);

    useEffect(() => () => clearTimeout(timer.current), []);

    const copy = (key, text) => {
        navigator.clipboard?.writeText(text);
        setCopiedKey(key);
        clearTimeout(timer.current);
        timer.current = setTimeout(() => setCopiedKey(null), 2000);
    };

    return [copiedKey, copy];
}

function CopyButton({ copied, onClick, label = 'Copy', className = '' }) {
    return (
        <button type="button" className={`api-copy ${className}`} onClick={onClick} aria-label={label}>
            <Icon name={copied ? 'Check' : 'FileText'} size={13} />
            {copied ? 'Copied' : label}
        </button>
    );
}

function MethodBadge({ method }) {
    return <span className={`api-method api-method-${method.toLowerCase()}`}>{method}</span>;
}

function CreateTokenForm({ scopes, expiryOptions, onClose }) {
    const form = useForm({ name: '', scopes: scopes.map((scope) => scope.value), expires_in_days: '90' });
    const allSelected = form.data.scopes.length === scopes.length;

    const toggleScope = (value) => {
        form.setData('scopes', form.data.scopes.includes(value)
            ? form.data.scopes.filter((scope) => scope !== value)
            : [...form.data.scopes, value]);
    };

    const submit = (event) => {
        event.preventDefault();
        form.post(route('developer.tokens.store'), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="Plus" size={18} /></span> Create API token</h3>
            </div>

            <div className="space-y-5">
                <div className="grid gap-4 sm:grid-cols-[1fr_180px]">
                    <div className="form-field">
                        <InputLabel htmlFor="token_name" value="Token name" />
                        <TextInput id="token_name" className="block w-full" maxLength={100} placeholder="e.g. Production server" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} isFocused />
                        <p className="form-hint">Name it after the app or server that will use it.</p>
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="form-field">
                        <InputLabel htmlFor="token_expiry" value="Expires" />
                        <select id="token_expiry" className="form-select w-full" value={form.data.expires_in_days} onChange={(event) => form.setData('expires_in_days', event.target.value)}>
                            {expiryOptions.map((days) => <option key={days} value={days}>In {days} days</option>)}
                            <option value="">Never</option>
                        </select>
                        <InputError message={form.errors.expires_in_days} />
                    </div>
                </div>

                <fieldset>
                    <div className="flex items-center justify-between gap-3">
                        <legend className="text-sm font-medium text-ink">Permissions</legend>
                        <button
                            type="button"
                            className="text-xs text-link"
                            onClick={() => form.setData('scopes', allSelected ? [] : scopes.map((scope) => scope.value))}
                        >
                            {allSelected ? 'Clear all' : 'Select all'}
                        </button>
                    </div>
                    <p className="form-hint">Give each integration only what it needs.</p>
                    <div className="mt-3 grid gap-2 sm:grid-cols-2">
                        {scopes.map((scope) => (
                            <label key={scope.value} className={`api-scope ${form.data.scopes.includes(scope.value) ? 'is-active' : ''}`}>
                                <Checkbox className="mt-0.5" checked={form.data.scopes.includes(scope.value)} onChange={() => toggleScope(scope.value)} />
                                <span className="min-w-0">
                                    <code className="text-xs font-semibold">{scope.value}</code>
                                    <span className="block text-xs text-muted">{scope.description}</span>
                                </span>
                            </label>
                        ))}
                    </div>
                    <InputError message={form.errors.scopes} />
                </fieldset>
            </div>

            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton onClick={onClose} disabled={form.processing}>Cancel</SecondaryButton>
                <PrimaryButton type="submit" disabled={form.processing || form.data.scopes.length === 0}>Create token</PrimaryButton>
            </div>
        </form>
    );
}

function NewTokenReveal({ token, onDone }) {
    const [copiedKey, copy] = useCopy();
    const [confirmed, setConfirmed] = useState(false);

    return (
        <div className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="Shield" size={18} /></span> Your new API token</h3>
            </div>
            <div className="notice warning mb-4">
                <Icon name="WarningCircle" size={16} />
                <span>Copy it now and store it somewhere safe, such as your server's environment variables. For your security it will not be shown again.</span>
            </div>
            <div className="api-secret">
                <code>{token}</code>
                <CopyButton copied={copiedKey === 'token'} onClick={() => copy('token', token)} />
            </div>
            <label className="mt-4 flex items-center gap-2 text-sm">
                <Checkbox checked={confirmed} onChange={(event) => setConfirmed(event.target.checked)} />
                I have stored this token safely.
            </label>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <PrimaryButton type="button" onClick={onDone} disabled={!confirmed}>Done</PrimaryButton>
            </div>
        </div>
    );
}

function ApiReference({ baseUrl }) {
    const [activeId, setActiveId] = useState(allEndpoints[0].id);
    const [language, setLanguage] = useState('curl');
    const [copiedKey, copy] = useCopy();
    const endpoint = allEndpoints.find((item) => item.id === activeId);
    const sample = requestSample(endpoint, language, baseUrl);
    const response = responseSample(endpoint);

    return (
        <section className="card api-reference">
            <div className="card-header api-reference-header">
                <h3 className="card-title"><span className="icon-tile violet"><Icon name="FileText" size={18} /></span> API reference</h3>
                <span className="badge badge-gray">{allEndpoints.length} endpoints</span>
            </div>

            <div className="grid lg:grid-cols-[250px_minmax(0,1fr)]">
                <nav className="api-nav" aria-label="Endpoints">
                    {endpointGroups.map((group) => (
                        <div key={group.name} className="mb-4 last:mb-0">
                            <p className="api-nav-group">{group.name}</p>
                            {group.endpoints.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    className={`api-nav-item ${item.id === activeId ? 'is-active' : ''}`}
                                    onClick={() => setActiveId(item.id)}
                                    aria-current={item.id === activeId ? 'true' : undefined}
                                >
                                    <MethodBadge method={item.method} />
                                    <span className="truncate">{item.title}</span>
                                </button>
                            ))}
                        </div>
                    ))}
                </nav>

                <div className="min-w-0 space-y-6 p-6">
                    <div>
                        <h4 className="text-lg font-semibold text-ink">{endpoint.title}</h4>
                        <div className="api-endpoint mt-3">
                            <MethodBadge method={endpoint.method} />
                            <code className="min-w-0 flex-1 truncate">/api/v1{endpoint.path}</code>
                            <CopyButton copied={copiedKey === 'url'} onClick={() => copy('url', `${baseUrl}${endpoint.path}`)} label="Copy URL" />
                        </div>
                        <p className="mt-3 text-sm text-muted">{endpoint.description}</p>
                        <p className="mt-2 flex items-center gap-2 text-xs text-muted">
                            <Icon name="Shield" size={14} />
                            Permission: {endpoint.scope ? <code className="font-semibold text-ink">{endpoint.scope}</code> : 'any valid token'}
                        </p>
                    </div>

                    {endpoint.params.length > 0 && (
                        <div>
                            <h5 className="api-section-title">{endpoint.method === 'GET' ? 'Parameters' : 'Request body'}</h5>
                            <div className="re-table-wrap">
                                <div className="overflow-x-auto">
                                    <table className="re-table">
                                        <thead>
                                            <tr><th>Field</th><th>Type</th><th>Required</th><th>Description</th></tr>
                                        </thead>
                                        <tbody>
                                            {endpoint.params.map((param) => (
                                                <tr key={param.name}>
                                                    <td className="whitespace-nowrap"><code className="font-semibold">{param.name}</code>{param.in && <span className="ml-1 text-xs text-muted">({param.in})</span>}</td>
                                                    <td className="whitespace-nowrap"><code className="text-xs text-muted">{param.type}</code></td>
                                                    <td className="whitespace-nowrap">
                                                        {param.required === true && <span className="badge badge-danger">Required</span>}
                                                        {typeof param.required === 'string' && <span className="badge badge-warning">{param.required}</span>}
                                                        {!param.required && <span className="text-xs text-muted">Optional</span>}
                                                    </td>
                                                    <td className="text-muted">{param.description}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    )}

                    <div>
                        <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h5 className="api-section-title mb-0">Request</h5>
                            <PillTabs
                                kind="tabs"
                                size="sm"
                                label="Language"
                                value={language}
                                onChange={setLanguage}
                                items={languages.map((item) => ({ value: item.id, label: item.label }))}
                            />
                        </div>
                        <div className="api-code">
                            <CopyButton copied={copiedKey === 'request'} onClick={() => copy('request', sample)} className="api-code-copy" />
                            <pre>{sample}</pre>
                        </div>
                    </div>

                    <div>
                        <h5 className="api-section-title">
                            Response <span className={`badge ml-1 ${endpoint.response.status === 201 ? 'badge-purple' : 'badge-success'}`}>{endpoint.response.status} {endpoint.response.status === 201 ? 'Created' : 'OK'}</span>
                        </h5>
                        <div className="api-code">
                            <CopyButton copied={copiedKey === 'response'} onClick={() => copy('response', response)} className="api-code-copy" />
                            <pre>{response}</pre>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

export default function DeveloperIndex({ tokens, scopes, expiryOptions, rotationGraceHours, newToken, baseUrl }) {
    const confirm = useConfirm();
    const [copiedKey, copy] = useCopy();
    const [showCreate, setShowCreate] = useState(false);
    const [revealedToken, setRevealedToken] = useState(newToken ?? null);

    useEffect(() => {
        if (newToken) {
            setRevealedToken(newToken);
        }
    }, [newToken]);

    const activeTokens = tokens.filter((token) => !token.is_expired && !token.rotated_at).length;

    const tabs = [
        { id: 'tokens', label: 'API tokens', icon: 'Shield', count: tokens.length },
        { id: 'reference', label: 'API reference', icon: 'FileText', count: allEndpoints.length },
    ];
    const [activeTab, setActiveTab] = useState(() => (window.location.hash === '#reference' ? 'reference' : 'tokens'));

    const selectTab = (tabId) => {
        setActiveTab(tabId);
        window.history.replaceState(window.history.state, '', `#${tabId}`);
    };

    const rotate = async (token) => {
        const confirmed = await confirm({
            title: `Rotate "${token.name}"?`,
            message: `A new secret is created now. The current one keeps working for ${rotationGraceHours} hours so you can update your integration without downtime.`,
            confirmLabel: 'Rotate token',
            tone: 'primary',
        });

        if (confirmed) {
            router.post(route('developer.tokens.rotate', token.id), {}, { preserveScroll: true });
        }
    };

    const revoke = async (token) => {
        const confirmed = await confirm({
            title: `Revoke "${token.name}"?`,
            message: 'Any integration using this token stops working immediately. This cannot be undone.',
            confirmLabel: 'Revoke token',
        });

        if (confirmed) {
            router.delete(route('developer.tokens.destroy', token.id), { preserveScroll: true });
        }
    };

    const columns = [
        {
            label: 'Name',
            render: (token) => (
                <div>
                    <span className="font-medium">{token.name}</span>
                    <p className="text-xs text-muted">Created {formatDate(token.created_at)}</p>
                </div>
            ),
        },
        {
            label: 'Permissions',
            render: (token) => (
                <div className="flex flex-wrap gap-1">
                    {token.scopes.includes('*')
                        ? <span className="badge badge-purple">Full access</span>
                        : token.scopes.map((scope) => <span key={scope} className="badge badge-gray">{scope}</span>)}
                </div>
            ),
        },
        {
            label: 'Status',
            render: (token) => {
                const status = tokenStatus(token);

                return <span className={`badge ${status.className}`}>{status.label}</span>;
            },
        },
        {
            label: 'Last used',
            className: 'text-muted',
            render: (token) => formatDate(token.last_used_at) ?? 'Never',
        },
        {
            label: 'Expires',
            className: 'text-muted',
            render: (token) => formatDate(token.expires_at) ?? 'Never',
        },
        {
            label: 'Actions',
            className: 'text-right',
            render: (token) => (
                <div className="inline-flex gap-2">
                    {!token.rotated_at && !token.is_expired && (
                        <button type="button" className="action-btn" title="Rotate token" aria-label={`Rotate ${token.name}`} onClick={() => rotate(token)}>
                            <Icon name="ArrowsClockwise" size={16} />
                        </button>
                    )}
                    <button type="button" className="action-btn hover:!border-danger hover:!text-danger" title="Revoke token" aria-label={`Revoke ${token.name}`} onClick={() => revoke(token)}>
                        <Icon name="Tray" size={16} />
                    </button>
                </div>
            ),
        },
    ];


    return (
        <AuthenticatedLayout>
            <Head title="Developer API" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Code" size={20} /></span>
                    <div className="min-w-0 flex-1">
                        <h1 className="page-title flex flex-wrap items-center gap-2">Developer API <span className="badge badge-primary">v1</span></h1>
                        <p className="page-subtitle">Send SMS, passcodes and voice calls from your own apps with a simple REST API.</p>
                    </div>
                    <PrimaryButton type="button" onClick={() => setShowCreate(true)}>
                        <Icon name="Plus" size={16} /> Create token
                    </PrimaryButton>
                </div>

                <section className="card api-facts">
                    <div className="api-fact api-fact-wide">
                        <p className="api-fact-label"><Icon name="Globe" size={14} /> Base URL</p>
                        <div className="api-endpoint">
                            <code className="min-w-0 flex-1 truncate">{baseUrl}</code>
                            <CopyButton copied={copiedKey === 'base'} onClick={() => copy('base', baseUrl)} />
                        </div>
                    </div>
                    <div className="api-fact">
                        <p className="api-fact-label"><Icon name="Shield" size={14} /> Authentication</p>
                        <p className="api-fact-value">Bearer token</p>
                        <p className="api-fact-hint">Sent in the Authorization header</p>
                    </div>
                    <div className="api-fact">
                        <p className="api-fact-label"><Icon name="Lightning" size={14} /> Rate limit</p>
                        <p className="api-fact-value">60 requests / min</p>
                        <p className="api-fact-hint">OTP and voice: 10 / min</p>
                    </div>
                    <div className="api-fact">
                        <p className="api-fact-label"><Icon name="Code" size={14} /> Active tokens</p>
                        <p className="api-fact-value">{activeTokens}</p>
                        <p className="api-fact-hint">{tokens.length} in total</p>
                    </div>
                </section>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile amber"><Icon name="Lightning" size={18} /></span> Quick start</h3>
                    </div>
                    <ol className="api-steps">
                        <li>
                            <strong>Create a token</strong>
                            <span>Choose only the permissions your integration needs and store the secret on your server.</span>
                        </li>
                        <li>
                            <strong>Authenticate requests</strong>
                            <span>Send <code>Authorization: Bearer YOUR_TOKEN</code> and <code>Accept: application/json</code> with every call.</span>
                        </li>
                        <li>
                            <strong>Send your first SMS</strong>
                            <span>POST to <code>/messages</code>, then read delivery reports from <code>/messages/{'{id}'}</code>.</span>
                        </li>
                    </ol>
                    <p className="form-hint mt-4">
                        Tokens are separate from your web login, so signing out or an idle timeout never stops them. Phone numbers can be sent as
                        {' '}<code>0712345678</code> or <code>+255712345678</code>; Kenyan (+254) and Ugandan (+256) numbers are also accepted for SMS and OTP.
                    </p>
                </section>

                <div>
                    <PillTabs
                        kind="tabs"
                        label="Developer sections"
                        value={activeTab}
                        onChange={selectTab}
                        items={tabs.map((tab) => ({ ...tab, value: tab.id, id: `tab-${tab.id}`, controls: `panel-${tab.id}` }))}
                    />

                    <div id={`panel-${activeTab}`} role="tabpanel" aria-labelledby={`tab-${activeTab}`} className="pt-5">
                        {activeTab === 'tokens' ? (
                            <DataTable
                                title="API tokens"
                                count={tokens.length}
                                columns={columns}
                                rows={tokens}
                                emptyMessage="No API tokens yet. Create one to start using the API."
                                emptyIcon="Code"
                            />
                        ) : (
                            <div className="space-y-6">
                                <ApiReference baseUrl={baseUrl} />

                        <section className="card">
                            <div className="card-header">
                                <h3 className="card-title"><span className="icon-tile"><Icon name="WarningCircle" size={18} /></span> Errors</h3>
                            </div>
                            <p className="form-hint mb-4">Errors return JSON with a human-readable <code>message</code>. Successful requests return 200 or 201.</p>
                            <div className="grid gap-3 md:grid-cols-2">
                                {errorCodes.map((error) => (
                                    <div key={error.status} className="api-error">
                                        <span className="api-error-code">{error.status}</span>
                                        <div className="min-w-0">
                                            <p className="text-sm font-semibold text-ink">{error.title}</p>
                                            <p className="text-xs text-muted">{error.description}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>
                            </div>
                        )}
                    </div>
                </div>


                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>

            <Modal show={showCreate} onClose={() => setShowCreate(false)} maxWidth="lg">
                {showCreate && <CreateTokenForm scopes={scopes} expiryOptions={expiryOptions} onClose={() => setShowCreate(false)} />}
            </Modal>

            <Modal show={Boolean(revealedToken)} closeable={false} maxWidth="md">
                {revealedToken && <NewTokenReveal token={revealedToken} onDone={() => setRevealedToken(null)} />}
            </Modal>
        </AuthenticatedLayout>
    );
}
