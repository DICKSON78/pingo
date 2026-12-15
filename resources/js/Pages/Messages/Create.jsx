import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import ContactPicker, { emptySelection, selectionCount } from '@/Components/ContactPicker';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { smsSegments } from '@/lib/smsSegments';
import { Head, Link, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useMemo, useState } from 'react';

function toLocalInput(date) {
    const offset = date.getTimezoneOffset();

    return new Date(date.getTime() - offset * 60000).toISOString().slice(0, 16);
}

const ESTIMATE_DEBOUNCE_MS = 400;

export default function MessagesCreate({ contactsTotal, contactLists, templates, senderNames, whatsappTemplates, credits, gatewayConfigured, testMode = false, preselectedGroupId = null, pricing }) {
    const form = useForm({
        body: '',
        channel: 'sms',
        sender_name: senderNames?.[0]?.name ?? '',
        whatsapp_template_id: '',
        template_params: '',
        // Opened from a group's "Send message" button: that group starts selected.
        contact_lists: contactLists.some((list) => list.id === preselectedGroupId) ? [preselectedGroupId] : [],
        phone_numbers: '',
        template_id: '',
        scheduled_at: '',
    });
    const [selection, setSelection] = useState(emptySelection);
    const [estimate, setEstimate] = useState(null);
    const [estimating, setEstimating] = useState(false);
    const [newGroupName, setNewGroupName] = useState('');
    const [savingGroup, setSavingGroup] = useState(false);
    const [groupError, setGroupError] = useState('');
    const hasPickedContacts = selection.all || selection.selected.length > 0;

    const saveSelectionAsGroup = () => {
        setGroupError('');
        setSavingGroup(true);
        const name = newGroupName.trim();

        router.post(
            route('contact-lists.from-selection'),
            {
                name,
                all_contacts: selection.all,
                contacts: selection.all ? [] : selection.selected,
                excluded_contacts: selection.all ? selection.excluded : [],
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['contactLists', 'flash', 'errors'],
                onSuccess: (page) => {
                    // The new group now holds these contacts: select the group instead of the individual picks.
                    const created = page.props.contactLists.find((list) => list.name === name);
                    if (created) {
                        form.setData('contact_lists', [...new Set([...form.data.contact_lists, created.id])]);
                        setSelection(emptySelection);
                    }
                    setNewGroupName('');
                },
                onError: (errors) => setGroupError(errors.name || errors.contacts || 'The group could not be created.'),
                onFinish: () => setSavingGroup(false),
            },
        );
    };

    const toggleList = (id) => {
        const selected = form.data.contact_lists.includes(id)
            ? form.data.contact_lists.filter((item) => item !== id)
            : [...form.data.contact_lists, id];

        form.setData('contact_lists', selected);
    };

    const manualNumbers = useMemo(
        () =>
            form.data.phone_numbers
                .split(/[\n,]+/)
                .map((value) => value.trim())
                .filter(Boolean),
        [form.data.phone_numbers],
    );

    const audience = useMemo(
        () => ({
            all_contacts: selection.all,
            contacts: selection.all ? [] : selection.selected,
            excluded_contacts: selection.all ? selection.excluded : [],
            contact_lists: form.data.contact_lists,
            phone_numbers: manualNumbers,
        }),
        [selection, form.data.contact_lists, manualNumbers],
    );

    const hasAudience =
        selection.all || selection.selected.length > 0 || form.data.contact_lists.length > 0 || manualNumbers.length > 0;

    const segments = smsSegments(form.data.body);
    const isSms = form.data.channel === 'sms';
    const localCreditsPerRecipient = isSms
        ? (pricing.metered ? Math.max(segments.segments, 1) : 1) * pricing.smsCreditsPerPart
        : pricing.whatsappCredits;

    // Rough count while the server works out the exact, de-duplicated number.
    const roughRecipients =
        selectionCount(selection, contactsTotal) +
        manualNumbers.length +
        contactLists
            .filter((list) => form.data.contact_lists.includes(list.id))
            .reduce((total, list) => total + list.contacts_count, 0);

    useEffect(() => {
        if (!hasAudience) {
            setEstimate(null);
            setEstimating(false);

            return undefined;
        }

        const controller = new AbortController();
        setEstimating(true);
        const timer = setTimeout(() => {
            axios
                .post(route('messages.estimate'), { ...audience, body: form.data.body, channel: form.data.channel }, { signal: controller.signal })
                .then((response) => {
                    setEstimate(response.data);
                    setEstimating(false);
                })
                .catch((error) => {
                    if (!axios.isCancel(error)) {
                        setEstimate(null);
                        setEstimating(false);
                    }
                });
        }, ESTIMATE_DEBOUNCE_MS);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [audience, hasAudience, form.data.body, form.data.channel]);

    const recipients = estimate ? estimate.recipients : roughRecipients;
    const creditsRequired = estimate ? estimate.credits_required : roughRecipients * localCreditsPerRecipient;
    const notEnoughCredits = creditsRequired > credits;

    const submit = (event) => {
        event.preventDefault();

        // Inertia's transform() returns nothing, so it is called on its own before post().
        form.transform((data) => ({
            ...data,
            ...audience,
            // The picker gives local wall-clock time; send an exact instant so the server schedules it correctly.
            scheduled_at: data.scheduled_at ? new Date(data.scheduled_at).toISOString() : '',
        }));
        form.post(route('messages.store'));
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

                {testMode && (
                    <div className="notice error">
                        <Icon name="WarningCircle" size={16} />
                        <span>
                            Test mode: messages are written to the log and marked as sent, but never reach a phone.
                            Set SMS_GATEWAY=pingo in .env to send real SMS.
                        </span>
                    </div>
                )}

                <form onSubmit={submit} className="grid gap-5 *:min-w-0 lg:grid-cols-3">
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
                                    {isSms && (
                                        <p className="form-hint" aria-live="polite">
                                            {segments.length} characters, {segments.segments} {segments.segments === 1 ? 'part' : 'parts'}
                                            {segments.encoding === 'unicode' ? ' (special characters: 70 per part, 63 when split)' : ' (160 per part, 153 when split)'}
                                            {segments.segments > 0 && `, ${segments.remaining} left in this part`}
                                        </p>
                                    )}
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

                            <div className="grid gap-5 *:min-w-0 sm:grid-cols-2">
                                <div>
                                    <div className="flex items-center justify-between">
                                        <InputLabel value="Groups" />
                                        <Link href={route('contact-lists.index')} className="text-xs text-link">
                                            Manage groups
                                        </Link>
                                    </div>
                                    <div className="mt-2 max-h-64 space-y-2 overflow-y-auto rounded-inner border border-border p-3">
                                        {contactLists.length === 0 && (
                                            <p className="text-sm text-muted">
                                                No groups yet. Pick contacts on the right and save them as a group.
                                            </p>
                                        )}
                                        {contactLists.map((list) => (
                                            <label key={list.id} className="form-check">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.contact_lists.includes(list.id)}
                                                    onChange={() => toggleList(list.id)}
                                                    className="form-check-input"
                                                />
                                                <span className="flex-1">{list.name}</span>
                                                <span className="text-xs text-muted">{list.contacts_count.toLocaleString()}</span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError message={form.errors.contact_lists} />
                                </div>

                                <div>
                                    <InputLabel value="Individual contacts" />
                                    <div className="mt-2">
                                        <ContactPicker
                                            value={selection}
                                            onChange={setSelection}
                                            contactsTotal={contactsTotal}
                                            error={form.errors.contacts || form.errors.excluded_contacts || form.errors.all_contacts}
                                        />
                                    </div>
                                    {hasPickedContacts && (
                                        <div className="mt-3 space-y-1">
                                            <InputLabel htmlFor="new_group_name" value="Save these contacts as a group" />
                                            <div className="flex gap-2">
                                                <TextInput
                                                    id="new_group_name"
                                                    className="block w-full"
                                                    placeholder="e.g. Customers Arusha"
                                                    value={newGroupName}
                                                    onChange={(event) => setNewGroupName(event.target.value)}
                                                    onKeyDown={(event) => {
                                                        if (event.key === 'Enter') {
                                                            event.preventDefault();
                                                            if (newGroupName.trim() !== '') saveSelectionAsGroup();
                                                        }
                                                    }}
                                                />
                                                <button
                                                    type="button"
                                                    className="btn-outline shrink-0"
                                                    disabled={savingGroup || newGroupName.trim() === ''}
                                                    onClick={saveSelectionAsGroup}
                                                >
                                                    <Icon name="Plus" size={14} />
                                                    Create group
                                                </button>
                                            </div>
                                            <InputError message={groupError} />
                                        </div>
                                    )}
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
                                <p className="form-hint">Numbers in Kenya (+254), Tanzania (+255) and Uganda (+256).</p>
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
                        <div className="space-y-3 text-sm" aria-live="polite">
                            <div className="flex items-center justify-between">
                                <span className="text-muted">Available credits</span>
                                <span className="font-semibold text-ink">{credits.toLocaleString()}</span>
                            </div>
                            <div className="flex items-center justify-between">
                                <span className="text-muted">Recipients</span>
                                <span className="font-semibold text-ink">
                                    {recipients.toLocaleString()}
                                    {estimating && <span className="ml-1 text-xs font-normal text-muted">checking</span>}
                                </span>
                            </div>
                            {isSms && (
                                <div className="flex items-center justify-between">
                                    <span className="text-muted">Parts per message</span>
                                    <span className="font-semibold text-ink">{Math.max(segments.segments, 1)}</span>
                                </div>
                            )}
                            <div className="flex items-center justify-between">
                                <span className="text-muted">Credits per recipient</span>
                                <span className="font-semibold text-ink">{estimate ? estimate.credits_per_recipient : localCreditsPerRecipient}</span>
                            </div>
                            <div className="flex items-center justify-between border-t border-border pt-3">
                                <span className="text-muted">Credits needed</span>
                                <span className="badge badge-primary text-base">{creditsRequired.toLocaleString()}</span>
                            </div>
                        </div>
                        {estimate?.skipped > 0 && (
                            <div className="notice mt-4">
                                <Icon name="Info" size={16} />
                                <span>
                                    {estimate.skipped.toLocaleString()} {estimate.skipped === 1 ? 'number is' : 'numbers are'} outside the supported countries or not valid and will be skipped.
                                </span>
                            </div>
                        )}
                        {notEnoughCredits && (
                            <div className="notice error mt-4">
                                <Icon name="WarningCircle" size={16} />
                                You need {(creditsRequired - credits).toLocaleString()} more credits to send this campaign.
                            </div>
                        )}
                        <div className="mt-5 flex flex-col gap-2">
                            <PrimaryButton
                                type="submit"
                                className="w-full"
                                disabled={form.processing || !hasAudience || recipients === 0 || notEnoughCredits}
                            >
                                {form.data.scheduled_at ? 'Schedule campaign' : 'Send now'}
                            </PrimaryButton>
                            <Link href={route('contacts.index')} className="text-link self-center text-xs">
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
