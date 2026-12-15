import DataTable from '@/Components/DataTable';
import { useConfirm } from '@/Components/ConfirmDialog';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function TemplateForm({ item, onClose }) {
    const editing = Boolean(item);
    const form = useForm({ name: item?.name ?? '', body: item?.body ?? '' });

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (editing) {
            form.put(route('templates.update', item.id), options);
        } else {
            form.post(route('templates.store'), options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="FileText" size={18} /></span>{editing ? 'Edit template' : 'New template'}</h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="name" value="Name" />
                    <input id="name" className="form-input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="body" value="Message body" />
                    <textarea id="body" rows="5" className="form-textarea" value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} />
                    <InputError message={form.errors.body} />
                </div>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>{editing ? 'Save changes' : 'Create template'}</PrimaryButton>
            </div>
        </form>
    );
}

export default function TemplatesIndex({ templates }) {
    const confirm = useConfirm();
    const [showForm, setShowForm] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const closeForm = () => { setShowForm(false); setEditingItem(null); };

    const columns = [
        { label: 'Name', key: 'name', render: (item) => <span className="font-medium">{item.name}</span> },
        {
            label: 'Message',
            render: (item) => <span className="block max-w-md truncate">{item.body}</span>,
        },
        {
            label: 'Actions',
            className: 'text-right',
            render: (item) => (
                <span className="flex items-center justify-end gap-1">
                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-primary hover:bg-primary-light" title="Edit" onClick={() => { setEditingItem(item); setShowForm(true); }}>
                        <Icon name="FileText" size={14} />
                    </button>
                    <button type="button" className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger/10" title="Delete" onClick={async () => {
                        if (await confirm({ title: `Delete the template "${item.name}"?`, message: 'Saved messages already sent are not affected.', confirmLabel: 'Delete template' })) {
                            router.delete(route('templates.destroy', item.id), { preserveScroll: true });
                        }
                    }}>
                        <Icon name="Tray" size={14} />
                    </button>
                </span>
            ),
        },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Templates" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="FileText" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Message templates</h1>
                        <p className="page-subtitle">Save messages you send again and again.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => { setEditingItem(null); setShowForm(true); }}>
                            <Icon name="Plus" size={16} /> New template
                        </PrimaryButton>
                    </div>
                </div>

                <DataTable
                    title="Message templates"
                    count={templates.total}
                    columns={columns}
                    rows={templates.data}
                    links={templates.links}
                    emptyMessage="No templates yet"
                    emptyIcon="FileText"
                />

                <Modal show={showForm} onClose={closeForm}>
                    {showForm && <TemplateForm item={editingItem} onClose={closeForm} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
