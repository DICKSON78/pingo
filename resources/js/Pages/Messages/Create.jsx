import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

function toLocalInput(date) {
    const offset = date.getTimezoneOffset();

    return new Date(date.getTime() - offset * 60000).toISOString().slice(0, 16);
}

export default function MessagesCreate({ contacts, contactLists, templates, senderNames, whatsappTemplates, credits, gatewayConfigured }) {
    const form = useForm({
        body: '',
        channel: 'sms',
        sender_name: senderNames?.[0]?.name ?? '',
        whatsapp_template_id: '',
        template_params: '',
        contacts: [],
        contact_lists: [],
        phone_numbers: '',
        template_id: '',
        scheduled_at: '',
    });

    const toggle = (field, id) => {
        const selected = form.data[field].includes(id)
            ? form.data[field].filter((item) => item !== id)
            : [...form.data[field], id];

        form.setData(field, selected);
    };

    const manualNumbers = form.data.phone_numbers
        .split(/[\n,]+/)
        .map((value) => value.trim())
        .filter(Boolean);

    const selectedContactPhones = contacts
        .filter((contact) => form.data.contacts.includes(contact.id))
        .map((contact) => contact.phone_number);

    const estimatedRecipients =
        new Set([...selectedContactPhones, ...manualNumbers]).size +
        contactLists
            .filter((list) => form.data.contact_lists.includes(list.id))
            .reduce((total, list) => total + list.contacts_count, 0);

    const submit = (event) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            phone_numbers: manualNumbers,
        })).post(route('messages.store'));
    };

    return (
        <AuthenticatedLayout>
            <Head title="Compose SMS" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile">
                        <Icon name="PaperPlaneTilt" size={20} />
                    </span>
                    <div className="min-w-0">
                        <h1 className="page-title">Compose SMS</h1>
                        <p className="page-subtitle">Write a message and choose your recipients.</p>
                    </div>
                    <div className="page-header-actions">
                        <Link href={route('messages.index')} className="btn-outline">
                            <Icon name="ArrowLeft" size={16} />
                            Campaigns
                        </Link>
                    </div>
                </div>

                <form onSubmit={submit} className="grid gap-5 lg:grid-cols-3">
                    <div className="space-y-5 lg:col-span-2">
                        <section className="card">
                            <div className="card-header">
                                <h3 className="card-title">
                                    <span className="icon-tile">
                                        <Icon name="FileText" size={18} />
                                    </span>
                                    Message
                                </h3>
                            </div>

                            <div className="space-y-4">
                                <div className="form-field">
                                    <InputLabel htmlFor="channel" value="Channel" />
                                    <select
                                        id="channel"
                                        className="form-select"
                                        value={form.data.channel}
                                        onChange={(event) => form.setData('channel', event.target.value)}
                                    >
                                        <option value="sms">SMS</option>
                                        <option value="whatsapp">WhatsApp template</option>
                                    </select>
                                    <InputError message={form.errors.channel} />
                                </div>

                                {form.data.channel === 'whatsapp' && (
                                    <>
                                        <div className="form-field">
                                            <InputLabel htmlFor="whatsapp_template_id" value="Approved WhatsApp template" />
                                            <select
                                                id="whatsapp_template_id"
                                                className="form-select"
                                                value={form.data.whatsapp_template_id}
                                                onChange={(event) => form.setData('whatsapp_template_id', event.target.value)}
                                            >
                                                <option value="">Choose a template</option>
                                                {(whatsappTemplates ?? []).map((item) => (
                                                    <option key={item.id} value={item.id}>
                                                        {item.name} ({item.params_count} variable(s))
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError message={form.errors.whatsapp_template_id} />
                                        </div>
                                        <div className="form-field">
                                            <InputLabel htmlFor="template_params" value="Template variables (comma separated)" />
                                            <TextInput
                                                id="template_params"
                                                className="block w-full"
                                                placeholder="Asha, TXF-4821"
                                                value={form.data.template_params}
                                                onChange={(event) => form.setData('template_params', event.target.value)}
                                            />
                                            <p className="form-hint">Applied to every recipient in this campaign.</p>
                                            <InputError message={form.errors.template_params} />
                                        </div>
                                    </>
                                )}

                                <div className="form-field">
                                    <InputLabel htmlFor="sender_name" value="Sender name" />
                                    <select
                                        id="sender_name"
                                        className="form-select"
                                        value={form.data.sender_name}
                                        onChange={(event) => form.setData('sender_name', event.target.value)}
                                    >
                                        {senderNames.length === 0 && <option value="">No approved sender name</option>}
                                        {senderNames.map((item) => (
                                            <option key={item.id} value={item.name}>{item.name}</option>
                                        ))}
                                    </select>
                                    {!gatewayConfigured && (
                                        <div className="notice error">
                                            <Icon name="WarningCircle" size={16} />
                                            <span>SMS provider is not configured. Set your SMS provider API key in .env to load sender names.</span>
                                        </div>
                                    )}
                                    <p className="form-hint">Only approved, enabled sender names are shown.</p>
                                    <InputError message={form.errors.sender_name} />
                                </div>

                                <div className="form-field">
                                    <InputLabel htmlFor="template_id" value="Start from a template" />
                                    <select
                                        id="template_id"
                                        className="form-select"
                                        value={form.data.template_id}
                                        onChange={(event) => {
                                            const template = templates.find(
                                                (item) => String(item.id) === event.target.value,
                                            );
                                            form.setData('template_id', event.target.value);
                                            if (template) {
                                                form.setData('body', template.body);
                                            }
                                        }}
                                    >
                                        <option value="">Write your own</option>
                                        {templates.map((template) => (
                                            <option key={template.id} value={template.id}>
                                                {template.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="form-field">
                                    <InputLabel htmlFor="body" value="Message body" />
                                    <textarea
                                        id="body"
                                        rows="5"
                                        className="form-textarea"
                                        placeholder="Type your message here..."
                                        value={form.data.body}
                                        onChange={(event) => form.setData('body', event.target.value)}
                                    />
                                    <p className="form-hint">{form.data.body.length} characters</p>
                                    <InputError message={form.errors.body} />
                                </div>

                                <div className="form-field">
                                    <InputLabel htmlFor="scheduled_at" value="Send later (optional)" />
                                    <TextInput
                                        id="scheduled_at"
                                        type="datetime-local"
                                        className="block w-full"
                                        min={toLocalInput(new Date(Date.now() + 60000))}
                                        value={form.data.scheduled_at}
                                        onChange={(event) => form.setData('scheduled_at', event.target.value)}
                                    />
                                    <InputError message={form.errors.scheduled_at} />
                                </div>
                            </div>
                        </section>

                        <section className="card">
                            <div className="card-header">
                                <h3 className="card-title">
                                    <span className="icon-tile">
                                        <Icon name="UsersThree" size={18} />
                                    </span>
                                    Recipients
                                </h3>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <InputLabel value="Contact lists" />
                                    <div className="mt-2 max-h-48 space-y-2 overflow-y-auto rounded-inner border border-border p-3">
                                        {contactLists.length === 0 && (
                                            <p className="text-sm text-muted">No lists yet.</p>
                                        )}
                                        {contactLists.map((list) => (
                                            <label key={list.id} className="form-check">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.contact_lists.includes(list.id)}
                                                    onChange={() => toggle('contact_lists', list.id)}
                                                    className="form-check-input"
                                                />
                                                <span className="flex-1">{list.name}</span>
                                                <span className="text-xs text-muted">{list.contacts_count}</span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError message={form.errors.contact_lists} />
                                </div>

                                <div>
                                    <InputLabel value="Individual contacts" />
                                    <div className="mt-2 max-h-48 space-y-2 overflow-y-auto rounded-inner border border-border p-3">
                                        {contacts.length === 0 && (
                                            <p className="text-sm text-muted">No contacts yet.</p>
                                        )}
                                        {contacts.map((contact) => (
                                            <label key={contact.id} className="form-check">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.contacts.includes(contact.id)}
                                                    onChange={() => toggle('contacts', contact.id)}
                                                    className="form-check-input"
                                                />
                                                <span className="min-w-0 flex-1 truncate">{contact.name}</span>
                                                <span className="text-xs text-muted">{contact.phone_number}</span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError message={form.errors.contacts} />
                                </div>
                            </div>

                            <div className="form-field mt-5">
                                <InputLabel htmlFor="phone_numbers" value="Manual numbers" />
                                <textarea
                                    id="phone_numbers"
                                    rows="3"
                                    className="form-textarea"
                                    placeholder={"One number per line\n+255712345678"}
                                    value={form.data.phone_numbers}
                                    onChange={(event) => form.setData('phone_numbers', event.target.value)}
                                />
                                <InputError message={form.errors.phone_numbers} />
                                <InputError message={form.errors.recipients} />
                                <InputError message={form.errors.template_id} />
                            </div>
                        </section>
                    </div>

                    <aside className="card h-fit lg:sticky lg:top-6">
                        <div className="card-header">
                            <h3 className="card-title">
                                <span className="icon-tile">
                                    <Icon name="Wallet" size={18} />
                                </span>
                                Summary
                            </h3>
                        </div>
                        <div className="space-y-3 text-sm">
                            <div className="flex items-center justify-between">
                                <span className="text-muted">Available credits</span>
                                <span className="font-semibold text-ink">{credits}</span>
                            </div>
                            <div className="flex items-center justify-between">
                                <span className="text-muted">Estimated recipients</span>
                                <span className="font-semibold text-ink">{estimatedRecipients}</span>
                            </div>
                            <div className="flex items-center justify-between border-t border-border pt-3">
                                <span className="text-muted">Credits needed</span>
                                <span className="badge badge-primary text-base">{estimatedRecipients}</span>
                            </div>
                        </div>
                        {estimatedRecipients > credits && (
                            <div className="notice error mt-4">
                                <Icon name="WarningCircle" size={16} />
                                You need more credits to send this campaign.
                            </div>
                        )}
                        <div className="mt-5 flex flex-col gap-2">
                            <PrimaryButton
                                type="submit"
                                className="w-full"
                                disabled={form.processing || estimatedRecipients === 0}
                            >
                                {form.data.scheduled_at ? 'Schedule campaign' : 'Send now'}
                            </PrimaryButton>
                            <Link href={route('contacts.index')} className="text-center text-xs font-semibold text-primary-dark hover:underline">
                                Manage contacts
                            </Link>
                        </div>
                    </aside>
                </form>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
