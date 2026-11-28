import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import { useState } from 'react';

export default function VoiceCallouts({ callouts, contacts }) {
    const form = useForm({
        name: '',
        language: 'sw',
        message: '',
        contacts: [],
        phone_numbers: '',
    });
    const [estimate, setEstimate] = useState(null);
    const [quoteError, setQuoteError] = useState('');

    const manualNumbers = form.data.phone_numbers
        .split(/[\n,]+/)
        .map((value) => value.trim())
        .filter(Boolean);

    const people = form.data.contacts.length + manualNumbers.length;

    const toggleContact = (id) => {
        const selected = form.data.contacts.includes(id)
            ? form.data.contacts.filter((item) => item !== id)
            : [...form.data.contacts, id];
        form.setData('contacts', selected);
    };

    const getQuote = async () => {
        setQuoteError('');
        try {
            const response = await axios.post(route('voice.callouts.quote'), {
                ...form.data,
                phone_numbers: manualNumbers,
            });
            setEstimate(response.data);
        } catch (error) {
            setEstimate(null);
            setQuoteError(error.response?.data?.message ?? 'Unable to quote this call-out.');
        }
    };

    const submit = (event) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, phone_numbers: manualNumbers }))
            .post(route('voice.callouts.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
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
                        <p className="page-subtitle">Record a voice broadcast and price it before you send.</p>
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
                                <div className="max-h-44 space-y-1 overflow-y-auto rounded-inner border border-border p-2">
                                    {contacts.map((contact) => (
                                        <label key={contact.id} className="form-check">
                                            <input type="checkbox" className="form-check-input" checked={form.data.contacts.includes(contact.id)} onChange={() => toggleContact(contact.id)} />
                                            <span className="flex-1">{contact.name}</span>
                                            <span className="text-xs text-muted">{contact.phone_number}</span>
                                        </label>
                                    ))}
                                    {contacts.length === 0 && <p className="text-sm text-muted">No contacts yet.</p>}
                                </div>
                                <InputError message={form.errors.contacts} />
                            </div>
                            <div className="form-field">
                                <InputLabel htmlFor="callout_numbers" value="Additional numbers" />
                                <textarea id="callout_numbers" rows="4" className="form-textarea" placeholder={"One number per line\n0712345678"} value={form.data.phone_numbers} onChange={(e) => form.setData('phone_numbers', e.target.value)} />
                                <InputError message={form.errors['phone_numbers.*']} />
                            </div>
                        </div>

                        <div className="pocket-receipt">
                            <Icon name="Info" size={16} />
                            <span>Recipients: <strong>{people}</strong>. Calls are placed to Tanzanian numbers only.</span>
                        </div>

                        {quoteError && <div className="notice error"><Icon name="WarningCircle" size={16} /><span>{quoteError}</span></div>}
                        {estimate && (
                            <div className="notice success">
                                <Icon name="Check" size={16} />
                                <span>
                                    Estimate: <strong>{estimate.people} people</strong> ·{' '}
                                    <strong>{Number(estimate.estimated_cost).toLocaleString()} TZS</strong> ·
                                    available {Number(estimate.available).toLocaleString()} TZS
                                </span>
                            </div>
                        )}

                        <div className="flex gap-2">
                            <PrimaryButton type="button" onClick={getQuote} disabled={people === 0}>Get quote</PrimaryButton>
                            <PrimaryButton type="submit" disabled={form.processing || people === 0}>Start call-out</PrimaryButton>
                        </div>
                    </form>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="Call-outs" count={callouts.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th><th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th><th><span className="table-col"><TableIcon label="Recipients" /><span>Recipients</span></span></th><th><span className="table-col"><TableIcon label="Reserved" /><span>Reserved</span></span></th><th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th></tr>
                            </thead>
                            <tbody>
                                {callouts.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.name}</td>
                                        <td><span className="badge badge-primary">{item.status}</span></td>
                                        <td>{item.total}</td>
                                        <td>{Number(item.reserved).toLocaleString()} TZS</td>
                                        <td className="text-right">
                                            <div className="flex flex-wrap justify-end gap-1">
                                                <button type="button" className="btn-outline btn-xs" onClick={() => router.post(route('voice.callouts.refresh', item.id), {}, { preserveScroll: true })}>Refresh</button>
                                                <button type="button" className="btn-outline btn-xs" onClick={async () => {
                                                    try {
                                                        const response = await axios.get(route('voice.callouts.results', item.id));
                                                        window.alert(JSON.stringify(response.data, null, 2).slice(0, 2000));
                                                    } catch (error) {
                                                        window.alert(error.response?.data?.message ?? 'Unable to load results.');
                                                    }
                                                }}>Results</button>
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

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
