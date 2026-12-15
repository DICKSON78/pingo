import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import ContactPicker, { emptySelection } from '@/Components/ContactPicker';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import { Head, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useState } from 'react';

const formatCell = (value) => {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    return typeof value === 'object' ? JSON.stringify(value) : String(value);
};

function CalloutResults({ callout, onClose }) {
    const [state, setState] = useState({ loading: true, rows: [], error: '' });

    useEffect(() => {
        const controller = new AbortController();

        axios.get(route('voice.callouts.results', callout.id), { signal: controller.signal })
            .then((response) => setState({ loading: false, rows: Array.isArray(response.data) ? response.data : [], error: '' }))
            .catch((error) => {
                if (!axios.isCancel(error)) {
                    setState({ loading: false, rows: [], error: error.response?.data?.message ?? 'Unable to load results.' });
                }
            });

        return () => controller.abort();
    }, [callout.id]);

    const columns = state.rows.length > 0 ? Object.keys(state.rows[0]).slice(0, 6) : [];

    return (
        <div className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="Phone" size={18} /></span> Results: {callout.name}</h3>
            </div>

            {state.loading && <p className="flex items-center gap-2 text-sm text-muted"><Icon name="CircleNotch" size={16} className="animate-spin" /> Loading results…</p>}
            {state.error && <div className="notice error"><Icon name="WarningCircle" size={16} /><span>{state.error}</span></div>}
            {!state.loading && !state.error && state.rows.length === 0 && <p className="text-sm text-muted">No call results yet. Try again once the calls have been made.</p>}

            {state.rows.length > 0 && (
                <div className="re-table-wrap max-h-[60vh] overflow-auto">
                    <table className="re-table">
                        <thead>
                            <tr>{columns.map((column) => <th key={column} className="capitalize">{column.replaceAll('_', ' ')}</th>)}</tr>
                        </thead>
                        <tbody>
                            {state.rows.map((row, index) => (
                                <tr key={row.id ?? index}>{columns.map((column) => <td key={column}>{formatCell(row[column])}</td>)}</tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton onClick={onClose}>Close</SecondaryButton>
            </div>
        </div>
    );
}

export default function VoiceCallouts({ callouts, contactsTotal, pricing }) {
    const [resultsFor, setResultsFor] = useState(null);
    const form = useForm({
        name: '',
        language: 'sw',
        message: '',
        phone_numbers: '',
    });
    const [selection, setSelection] = useState(emptySelection);
    const [estimate, setEstimate] = useState(null);
    const [quoteError, setQuoteError] = useState('');

    const manualNumbers = form.data.phone_numbers
        .split(/[\n,]+/)
        .map((value) => value.trim())
        .filter(Boolean);

    const people = selection.selected.length + manualNumbers.length;
    const payload = (data) => ({ ...data, contacts: selection.selected, phone_numbers: manualNumbers });

    // A credit check is only valid for the audience and message it was made for.
    useEffect(() => setEstimate(null), [selection, form.data.phone_numbers, form.data.message]);

    const getQuote = async () => {
        setQuoteError('');
        try {
            const response = await axios.post(route('voice.callouts.quote'), payload(form.data));
            setEstimate(response.data);
        } catch (error) {
            setEstimate(null);
            setQuoteError(error.response?.data?.message ?? 'Unable to quote this call-out.');
        }
    };

    const submit = (event) => {
        event.preventDefault();
        form.transform(payload);
        form.post(route('voice.callouts.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setSelection(emptySelection);
                setEstimate(null);
            },
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Voice Call-outs" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Phone" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Voice Call-outs</h1>
                        <p className="page-subtitle">Send a spoken message to many people and see the credits it needs first.</p>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile amber"><Icon name="Lightning" size={18} /></span> New call-out</h3>
                    </div>
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="form-field">
                                <InputLabel htmlFor="callout_name" value="Campaign name" />
                                <TextInput id="callout_name" className="block w-full" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                                <InputError message={form.errors.name} />
                            </div>
                            <div className="form-field">
                                <InputLabel htmlFor="callout_lang" value="Language" />
                                <select id="callout_lang" className="form-select" value={form.data.language} onChange={(e) => form.setData('language', e.target.value)}>
                                    <option value="sw">Swahili</option>
                                    <option value="en">English</option>
                                </select>
                                <InputError message={form.errors.language} />
                            </div>
                        </div>
                        <div className="form-field">
                            <InputLabel htmlFor="callout_message" value="Spoken message (max 500 chars)" />
                            <textarea id="callout_message" rows="3" className="form-textarea" placeholder="Habari {name}, tunakutakia Eid njema." value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} />
                            <p className="form-hint">Use {'{name}'} to insert each recipient's name. {form.data.message.length}/500</p>
                            <InputError message={form.errors.message} />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="form-field">
                                <InputLabel value="Contacts" />
                                <ContactPicker
                                    value={selection}
                                    onChange={setSelection}
                                    contactsTotal={contactsTotal}
                                    allowSelectAll={false}
                                    error={form.errors.contacts || form.errors['contacts.*']}
                                />
                            </div>
                            <div className="form-field">
                                <InputLabel htmlFor="callout_numbers" value="Additional numbers" />
                                <textarea id="callout_numbers" rows="4" className="form-textarea" placeholder={"One number per line\n0712345678"} value={form.data.phone_numbers} onChange={(e) => form.setData('phone_numbers', e.target.value)} />
                                <InputError message={form.errors['phone_numbers.*']} />
                            </div>
                        </div>

                        <div className="pocket-receipt">
                            <Icon name="Info" size={16} />
                            <span>
                                Recipients: <strong>{people.toLocaleString()}</strong>. Calls go to Tanzanian (+255) numbers only.
                                {pricing.metered && ` Each answered call costs ${pricing.creditsPerBlock} credits per ${pricing.blockSeconds} seconds. Credits for a full minute per person are held when the call-out starts, and unused credits come back when it ends.`}
                            </span>
                        </div>

                        {quoteError && <div className="notice error"><Icon name="WarningCircle" size={16} /><span>{quoteError}</span></div>}
                        {estimate && (
                            <div className={`notice ${estimate.can_afford ? 'success' : 'error'}`}>
                                <Icon name={estimate.can_afford ? 'Check' : 'WarningCircle'} size={16} />
                                <span>
                                    {estimate.people.toLocaleString()} {estimate.people === 1 ? 'person' : 'people'}, <strong>{estimate.credits_held.toLocaleString()} credits</strong> held.
                                    You have {estimate.credits_available.toLocaleString()} credits.
                                    {!estimate.can_afford && ' Buy more credits to start this call-out.'}
                                </span>
                            </div>
                        )}

                        <div className="flex gap-2">
                            <PrimaryButton type="button" onClick={getQuote} disabled={people === 0}>Check credits</PrimaryButton>
                            <PrimaryButton type="submit" disabled={form.processing || people === 0 || estimate?.can_afford === false}>Start call-out</PrimaryButton>
                        </div>
                    </form>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="Call-outs" count={callouts.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th><th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th><th><span className="table-col"><TableIcon label="Recipients" /><span>Recipients</span></span></th><th><span className="table-col"><TableIcon label="Credits" /><span>Credits</span></span></th><th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th></tr>
                            </thead>
                            <tbody>
                                {callouts.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.name}</td>
                                        <td><span className="badge badge-primary">{item.status}</span></td>
                                        <td>{item.total}</td>
                                        <td>
                                            {item.settled_at
                                                ? `${Number(item.credits_charged ?? 0).toLocaleString()} used`
                                                : `${Number(item.credits_reserved ?? 0).toLocaleString()} held`}
                                        </td>
                                        <td className="text-right">
                                            <div className="flex flex-wrap justify-end gap-1">
                                                <button type="button" className="btn-outline btn-xs" onClick={() => router.post(route('voice.callouts.refresh', item.id), {}, { preserveScroll: true })}>Refresh</button>
                                                <button type="button" className="btn-outline btn-xs" onClick={() => setResultsFor(item)}>Results</button>
                                                {['pause', 'resume', 'stop'].map((action) => (
                                                    <button key={action} type="button" className="btn-outline btn-xs" onClick={() => router.post(route('voice.callouts.control', item.id), { action }, { preserveScroll: true })}>
                                                        {action}
                                                    </button>
                                                ))}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {callouts.data.length === 0 && (
                                    <tr><td colSpan="5"><div className="table-empty"><Icon name="Phone" size={28} className="table-empty-icon" /><p className="table-empty-message">No call-outs yet.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={callouts.links} />
                </div>

                <Modal show={Boolean(resultsFor)} onClose={() => setResultsFor(null)} maxWidth="2xl">
                    {resultsFor && <CalloutResults callout={resultsFor} onClose={() => setResultsFor(null)} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
