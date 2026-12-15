import Icon from '@/Components/Icon';
import { useConfirm } from '@/Components/ConfirmDialog';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import DangerButton from '@/Components/DangerButton';
import DataTable from '@/Components/DataTable';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import useContactSearch from '@/hooks/useContactSearch';
import { useState } from 'react';

function ContactListForm({ contactList, onClose, onCreated }) {
    const editing = Boolean(contactList);
    const form = useForm({ name: contactList?.name ?? '' });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            form.put(route('contact-lists.update', contactList.id), { preserveScroll: true, onSuccess: onClose });

            return;
        }

        form.post(route('contact-lists.store'), {
            preserveScroll: true,
            onSuccess: (page) => onCreated(page.props.contactLists?.data?.[0] ?? null),
        });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="UsersThree" size={18} /></span>
                    {editing ? 'Rename group' : 'New group'}
                </h3>
            </div>
            <div className="form-field">
                <InputLabel htmlFor="list-name" value="Group name" />
                <TextInput
                    id="list-name"
                    className="block w-full"
                    value={form.data.name}
                    onChange={(event) => form.setData('name', event.target.value)}
                    autoFocus
                />
                <InputError message={form.errors.name} />
                {!editing && <p className="form-hint">You can add members right after creating the group.</p>}
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>
                    {editing ? 'Save name' : 'Create group'}
                </PrimaryButton>
            </div>
        </form>
    );
}

/**
 * Adds and removes list members one page at a time, so lists of any size stay quick.
 */
function ListMembers({ contactList, contactsTotal, onClose }) {
    const confirm = useConfirm();
    const [membersOnly, setMembersOnly] = useState(false);
    const { search, setSearch, debouncedSearch, page, setPage, contacts, pagination, loading, error, reload } = useContactSearch({
        memberOf: contactList.id,
        listId: membersOnly ? contactList.id : null,
        limit: 25,
    });
    const [busy, setBusy] = useState(false);

    const change = (method, payload) => {
        setBusy(true);
        router.visit(route(method === 'post' ? 'contact-lists.members.add' : 'contact-lists.members.remove', contactList.id), {
            method,
            data: payload,
            preserveScroll: true,
            preserveState: true,
            only: ['contactLists', 'flash'],
            onFinish: () => {
                setBusy(false);
                reload();
            },
        });
    };

    const toggle = (contact) => change(contact.in_list ? 'delete' : 'post', { contact_ids: [contact.id] });

    const pageIds = contacts.filter((contact) => !contact.in_list).map((contact) => contact.id);
    const bulkLabel = debouncedSearch ? `all ${pagination.total.toLocaleString()} matching` : `all ${contactsTotal.toLocaleString()} contacts`;

    const addAll = async () => {
        if (await confirm({ title: `Add ${bulkLabel} to "${contactList.name}"?`, confirmLabel: 'Add to group', tone: 'primary' })) {
            change('post', { all: true, search: debouncedSearch || null });
        }
    };

    const removeAll = async () => {
        if (await confirm({ title: `Remove ${bulkLabel} from "${contactList.name}"?`, message: 'The contacts stay in Pingo; only their membership of this group is removed.', confirmLabel: 'Remove from group' })) {
            change('delete', { all: true, search: debouncedSearch || null });
        }
    };

    return (
        <div className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="UsersThree" size={18} /></span>
                    Members of {contactList.name}
                </h3>
            </div>

            <div className="space-y-3">
                <div className="relative">
                    <Icon name="MagnifyingGlass" size={16} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted" />
                    <input
                        type="search"
                        className="form-input with-icon w-full"
                        placeholder="Search by name or number"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        aria-label="Search contacts"
                        autoFocus
                    />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <label className="form-check">
                        <input
                            type="checkbox"
                            className="form-check-input"
                            checked={membersOnly}
                            onChange={(event) => {
                                setMembersOnly(event.target.checked);
                                setPage(1);
                            }}
                        />
                        <span>Show members only</span>
                    </label>
                    <div className="flex gap-3">
                        {pageIds.length > 0 && (
                            <button type="button" disabled={busy} className="text-link" onClick={() => change('post', { contact_ids: pageIds })}>
                                Add this page
                            </button>
                        )}
                        <button type="button" disabled={busy} className="text-link" onClick={addAll}>
                            Add {bulkLabel}
                        </button>
                        <button type="button" disabled={busy} className="text-link text-link-danger" onClick={removeAll}>
                            Remove {bulkLabel}
                        </button>
                    </div>
                </div>

                <div className="max-h-80 space-y-2 overflow-y-auto rounded-inner border border-border p-3" aria-busy={loading || busy}>
                    {error && <p className="text-sm text-danger">{error}</p>}
                    {!error && !loading && contacts.length === 0 && (
                        <p className="text-sm text-muted">
                            {contactsTotal === 0 ? 'Add some contacts first.' : membersOnly ? 'No members match.' : 'No contacts match your search.'}
                        </p>
                    )}
                    {loading && contacts.length === 0 && <p className="text-sm text-muted">Loading contacts...</p>}
                    {contacts.map((contact) => (
                        <label key={contact.id} className={`form-check ${loading || busy ? 'opacity-60' : ''}`}>
                            <input
                                type="checkbox"
                                checked={Boolean(contact.in_list)}
                                disabled={busy}
                                onChange={() => toggle(contact)}
                                className="form-check-input"
                            />
                            <span className="min-w-0 flex-1 truncate">{contact.name}</span>
                            <span className="text-xs text-muted">{contact.phone_number}</span>
                        </label>
                    ))}
                </div>

                {pagination.total_pages > 1 && (
                    <div className="flex items-center justify-between text-xs">
                        <button type="button" className="page-btn" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                            Previous
                        </button>
                        <span className="text-muted">
                            Page {pagination.page} of {pagination.total_pages.toLocaleString()}
                        </span>
                        <button type="button" className="page-btn" disabled={page >= pagination.total_pages} onClick={() => setPage(page + 1)}>
                            Next
                        </button>
                    </div>
                )}
            </div>

            <div className="form-actions -mx-6 -mb-6 mt-6">
                <PrimaryButton type="button" onClick={onClose}>Done</PrimaryButton>
            </div>
        </div>
    );
}

export default function ContactListsIndex({ contactLists, contactsTotal }) {
    const [showForm, setShowForm] = useState(false);
    const [editingList, setEditingList] = useState(null);
    const [membersList, setMembersList] = useState(null);
    const closeForm = () => {
        setShowForm(false);
        setEditingList(null);
    };

    const [deletingList, setDeletingList] = useState(null);
    const [deleteBusy, setDeleteBusy] = useState(false);

    const deleteList = (contactList, withContacts) => {
        setDeleteBusy(true);
        router.delete(route('contact-lists.destroy', contactList.id), {
            data: { with_contacts: withContacts },
            preserveScroll: true,
            onFinish: () => {
                setDeleteBusy(false);
                setDeletingList(null);
            },
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Groups" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="UsersThree" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Groups</h1>
                        <p className="page-subtitle">Put contacts in groups and message a whole group at once.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => { setEditingList(null); setShowForm(true); }}>
                            <Icon name="Plus" size={16} />
                            New group
                        </PrimaryButton>
                    </div>
                </div>

                <DataTable
                    title="Groups"
                    count={contactLists.total}
                    rows={contactLists.data}
                    links={contactLists.links}
                    emptyMessage="No groups yet. Create one, then send a message to everyone in it."
                    emptyIcon="UsersThree"
                    columns={[
                        { label: 'Name', key: 'name', render: (item) => <span className="font-medium">{item.name}</span> },
                        { label: 'Members', key: 'contacts_count', render: (item) => `${item.contacts_count.toLocaleString()} contact(s)` },
                        {
                            label: 'Actions',
                            className: 'text-right',
                            render: (item) => (
                                <span className="flex items-center justify-end gap-1">
                                    <Link
                                        href={route('messages.create', { group: item.id })}
                                        className="btn-outline btn-xs"
                                        aria-label={`Send a message to ${item.name}`}
                                    >
                                        <Icon name="PaperPlaneTilt" size={14} />
                                        Send message
                                    </Link>
                                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light" title="Members" aria-label={`Members of ${item.name}`} onClick={() => setMembersList(item)}>
                                        <Icon name="UsersThree" size={14} />
                                    </button>
                                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light" title="Rename" aria-label={`Rename ${item.name}`} onClick={() => { setEditingList(item); setShowForm(true); }}>
                                        <Icon name="FileText" size={14} />
                                    </button>
                                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10" title="Delete" aria-label={`Delete ${item.name}`} onClick={() => setDeletingList(item)}>
                                        <Icon name="Tray" size={14} />
                                    </button>
                                </span>
                            ),
                        },
                    ]}
                />

                <Modal show={showForm} onClose={closeForm}>
                    {showForm && (
                        <ContactListForm
                            contactList={editingList}
                            onClose={closeForm}
                            onCreated={(created) => {
                                closeForm();
                                setMembersList(created);
                            }}
                        />
                    )}
                </Modal>

                <Modal show={Boolean(deletingList)} onClose={() => setDeletingList(null)} maxWidth="md">
                    {deletingList && (
                        <div className="p-6">
                            <div className="card-header">
                                <h3 className="card-title">
                                    <span className="icon-tile"><Icon name="Tray" size={18} /></span>
                                    Delete "{deletingList.name}"?
                                </h3>
                            </div>
                            <p className="text-sm text-muted">
                                Delete just the group and keep its {deletingList.contacts_count.toLocaleString()} contact(s), or remove
                                those contacts from Pingo as well. Removed contacts are also taken out of your other groups, and
                                this cannot be undone. Past campaign reports are not affected.
                            </p>
                            <div className="form-actions -mx-6 -mb-6 mt-6 flex-wrap">
                                <SecondaryButton type="button" onClick={() => setDeletingList(null)} disabled={deleteBusy}>Cancel</SecondaryButton>
                                <SecondaryButton type="button" onClick={() => deleteList(deletingList, false)} disabled={deleteBusy}>
                                    Delete group only
                                </SecondaryButton>
                                {deletingList.contacts_count > 0 && (
                                    <DangerButton type="button" onClick={() => deleteList(deletingList, true)} disabled={deleteBusy}>
                                        Delete group and {deletingList.contacts_count.toLocaleString()} contact(s)
                                    </DangerButton>
                                )}
                            </div>
                        </div>
                    )}
                </Modal>

                <Modal show={Boolean(membersList)} onClose={() => setMembersList(null)} maxWidth="2xl">
                    {membersList && (
                        <ListMembers contactList={membersList} contactsTotal={contactsTotal} onClose={() => setMembersList(null)} />
                    )}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
