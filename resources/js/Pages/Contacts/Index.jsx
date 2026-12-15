import GoogleIcon from '@/Components/GoogleIcon';
import { useConfirm } from '@/Components/ConfirmDialog';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import TableEmptyState from '@/Components/TableEmptyState';
import TableIcon from '@/Components/TableIcon';
import TableToolbar from '@/Components/TableToolbar';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function ContactForm({ contact, onClose }) {
    const editing = Boolean(contact);
    const form = useForm({
        name: contact?.name ?? '',
        phone_number: contact?.phone_number ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        };

        if (editing) {
            form.put(route('contacts.update', contact.id), options);
        } else {
            form.post(route('contacts.store'), options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="AddressBook" size={18} /></span>
                    {editing ? 'Edit contact' : 'Add contact'}
                </h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="name" value="Name" />
                    <TextInput
                        id="name"
                        className="block w-full"
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        autoFocus
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="phone_number" value="Phone number" />
                    <TextInput
                        id="phone_number"
                        className="block w-full"
                        placeholder="0712345678 or +255712345678"
                        value={form.data.phone_number}
                        onChange={(event) => form.setData('phone_number', event.target.value)}
                    />
                    <p className="form-hint">Local numbers starting with 07 or 06 are saved as +255.</p>
                    <InputError message={form.errors.phone_number} />
                </div>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>
                    {editing ? 'Save changes' : 'Add contact'}
                </PrimaryButton>
            </div>
        </form>
    );
}

function ImportForm({ onClose }) {
    const form = useForm({ file: null });

    const submit = (event) => {
        event.preventDefault();

        form.post(route('contacts.import'), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="Tray" size={18} /></span>
                    Import contacts
                </h3>
            </div>
            <div className="notice mb-5">
                <Icon name="Info" size={18} />
                <span>Upload a CSV with <strong>name</strong> in column one and <strong>phone_number</strong> in column two. Numbers like 0712345678 are saved as +255712345678.</span>
            </div>
            <div className="form-field">
                <InputLabel htmlFor="import-file" value="CSV file" />
                <input
                    id="import-file"
                    type="file"
                    accept=".csv,.txt,text/csv"
                    onChange={(event) => form.setData('file', event.target.files[0])}
                    className="form-input"
                />
                <InputError message={form.errors.file} />
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing || !form.data.file}>Import</PrimaryButton>
            </div>
        </form>
    );
}

export default function ContactsIndex({ contacts, filters, googleConfigured = false, googleContactsPrompt = false }) {
    const confirm = useConfirm();
    const currentUserId = usePage().props.auth.user.id;
    const [formContact, setFormContact] = useState(null);
    const [showAdd, setShowAdd] = useState(false);
    const [showImport, setShowImport] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');

    useEffect(() => {
        setSearch(filters.search ?? '');
    }, [filters.search]);

    useEffect(() => {
        setFormContact(null);
        setShowAdd(false);
        setShowImport(false);
    }, [currentUserId]);

    const submitSearch = (event) => {
        event.preventDefault();
        router.get(route('contacts.index'), { search }, { preserveState: true, replace: true });
    };

    const deleteContact = async (contact) => {
        if (await confirm({ title: `Delete ${contact.name}?`, message: 'The contact is removed from Pingo and from all of your groups.', confirmLabel: 'Delete contact' })) {
            router.delete(route('contacts.destroy', contact.id), { preserveScroll: true });
        }
    };

    const closeForm = () => {
        setShowAdd(false);
        setFormContact(null);
    };

    return (
        <AuthenticatedLayout>
            <Head title="Contacts" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="AddressBook" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Contacts</h1>
                        <p className="page-subtitle">Manage the recipients for your SMS campaigns.</p>
                    </div>
                    <div className="page-header-actions">
                        {googleConfigured && (
                            // A full page visit: Google's permission screen cannot open inside an Inertia request.
                            <a href={route('auth.google.contacts')} className="btn-outline">
                                <GoogleIcon size={16} />
                                Import from Google
                            </a>
                        )}
                        <SecondaryButton onClick={() => router.post(route('contacts.sync'), {}, { preserveScroll: true })}>
                            <Icon name="Phone" size={16} />
                            Sync from Pingo
                        </SecondaryButton>
                        <SecondaryButton onClick={() => setShowImport(true)}>
                            <Icon name="Tray" size={16} />
                            Import CSV
                        </SecondaryButton>
                        <PrimaryButton onClick={() => setShowAdd(true)}>
                            <Icon name="Plus" size={16} />
                            Add contact
                        </PrimaryButton>
                    </div>
                </div>

                {googleConfigured && googleContactsPrompt && (
                    <section className="card flex flex-wrap items-center gap-4">
                        <span className="icon-tile"><GoogleIcon size={20} /></span>
                        <div className="min-w-0 flex-1">
                            <h2 className="font-semibold text-ink">Bring in your Google Contacts</h2>
                            <p className="text-sm text-muted">
                                Import the phone numbers saved in your Google account instead of typing them. They go into a
                                "Google Contacts" group you can message in one go. Pingo only reads names and numbers, once.
                            </p>
                        </div>
                        <a href={route('auth.google.contacts')} className="btn-primary">
                            <GoogleIcon size={16} />
                            Import from Google
                        </a>
                    </section>
                )}

                <div className="re-table-wrap">
                    <TableToolbar
                        title="Contacts"
                        count={contacts.total}
                        search={search}
                        onSearch={(value) => {
                            setSearch(value);
                            router.get(route('contacts.index'), { search: value }, { preserveState: true, replace: true });
                        }}
                        placeholder="Search name or phone number..."
                    />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Phone number" /><span>Phone number</span></span></th>
                                    <th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {contacts.data.map((contact) => (
                                    <tr key={contact.id}>
                                        <td>
                                            <div className="table-cell-content">
                                                <TableIcon label="Name" />
                                                <span className="min-w-0 font-medium">{contact.name}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div className="table-cell-content">
                                                <TableIcon label="Phone number" />
                                                <span className="min-w-0">{contact.phone_number}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div className="table-cell-content">
                                                <TableIcon label="Actions" />
                                                <span className="min-w-0">
                                                    <span className="flex items-center justify-end gap-1">
                                                        <button type="button" onClick={() => setFormContact(contact)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light" title="Edit">
                                                            <Icon name="FileText" size={14} />
                                                        </button>
                                                        <button type="button" onClick={() => deleteContact(contact)} className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10" title="Delete">
                                                            <Icon name="Tray" size={14} />
                                                        </button>
                                                    </span>
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {contacts.data.length === 0 && (
                                    <TableEmptyState colSpan={3} message="No contacts found" icon="AddressBook" />
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={contacts.links} />
                </div>

                <Modal show={showAdd || Boolean(formContact)} onClose={closeForm}>
                    {(showAdd || formContact) && <ContactForm contact={formContact} onClose={closeForm} />}
                </Modal>
                <Modal show={showImport} onClose={() => setShowImport(false)}>
                    {showImport && <ImportForm onClose={() => setShowImport(false)} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
