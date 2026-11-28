import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import DataTable from '@/Components/DataTable';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function ContactListForm({ contactList, contacts, onClose }) {
    const editing = Boolean(contactList);
    const existingIds = contactList?.contacts?.map((contact) => contact.id) ?? [];
    const form = useForm({
        name: contactList?.name ?? '',
        contacts: existingIds,
    });

    const toggleContact = (id) => {
        const selected = form.data.contacts.includes(id)
            ? form.data.contacts.filter((contactId) => contactId !== id)
            : [...form.data.contacts, id];

        form.setData('contacts', selected);
    };

    const submit = (event) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (editing) {
            form.put(route('contact-lists.update', contactList.id), options);
        } else {
            form.post(route('contact-lists.store'), options);
        }
    };

    return (
        <form onSubmit={submit} className="max-h-[80vh] overflow-y-auto p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="UsersThree" size={18} /></span>
                    {editing ? 'Edit contact list' : 'New contact list'}
                </h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="list-name" value="List name" />
                    <TextInput
                        id="list-name"
                        className="block w-full"
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        autoFocus
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel value="Members" />
                    <div className="mt-2 max-h-64 space-y-2 overflow-y-auto rounded-inner border border-border p-3">
                        {contacts.length === 0 && <p className="text-sm text-muted">Add some contacts first.</p>}
                        {contacts.map((contact) => (
                            <label key={contact.id} className="form-check">
                                <input
                                    type="checkbox"
                                    checked={form.data.contacts.includes(contact.id)}
                                    onChange={() => toggleContact(contact.id)}
                                    className="form-check-input"
                                />
                                <span className="flex-1">{contact.name}</span>
                                <span className="text-xs text-muted">{contact.phone_number}</span>
                            </label>
                        ))}
                    </div>
                    <InputError message={form.errors.contacts} />
                </div>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>
                    {editing ? 'Save changes' : 'Create list'}
                </PrimaryButton>
            </div>
        </form>
    );
}

export default function ContactListsIndex({ contactLists, contacts }) {
    const [showForm, setShowForm] = useState(false);
    const [editingList, setEditingList] = useState(null);
    const closeForm = () => {
        setShowForm(false);
        setEditingList(null);
    };

    const deleteList = (contactList) => {
        if (window.confirm(`Delete the list "${contactList.name}"?`)) {
            router.delete(route('contact-lists.destroy', contactList.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Contact lists" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="UsersThree" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Contact lists</h1>
                        <p className="page-subtitle">Group recipients for targeted bulk campaigns.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => { setEditingList(null); setShowForm(true); }}>
                            <Icon name="Plus" size={16} />
                            New list
                        </PrimaryButton>
                    </div>
                </div>

                <DataTable
                    title="Contact lists"
                    count={contactLists.total}
                    rows={contactLists.data}
                    links={contactLists.links}
                    emptyMessage="No contact lists yet"
                    emptyIcon="UsersThree"
                    columns={[
                        { label: 'Name', key: 'name', render: (item) => <span className="font-medium">{item.name}</span> },
                        { label: 'Members', key: 'contacts_count', render: (item) => `${item.contacts_count} contact(s)` },
                        {
                            label: 'Actions',
                            className: 'text-right',
                            render: (item) => (
                                <span className="flex items-center justify-end gap-1">
                                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light" title="Edit" onClick={() => { setEditingList(item); setShowForm(true); }}>
                                        <Icon name="FileText" size={14} />
                                    </button>
                                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10" title="Delete" onClick={() => deleteList(item)}>
                                        <Icon name="Tray" size={14} />
                                    </button>
                                </span>
                            ),
                        },
                    ]}
                />

                <Modal show={showForm} onClose={closeForm}>
                    {showForm && (
                        <ContactListForm contactList={editingList} contacts={contacts} onClose={closeForm} />
                    )}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
