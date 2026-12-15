import TableToolbar from '@/Components/TableToolbar';
import { useConfirm } from '@/Components/ConfirmDialog';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function TemplateForm({ item, onClose }) {
    const editing = Boolean(item);
    const form = useForm({
        name: item?.name ?? '',
        template_id: item?.template_id ?? '',
        preview: item?.preview ?? '',
        params_count: item?.params_count ?? 1,
        is_active: item?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (editing) {
            form.put(route('admin.whatsapp-templates.update', item.id), options);
        } else {
            form.post(route('admin.whatsapp-templates.store'), options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="ChatCenteredDots" size={18} /></span>
                    {editing ? 'Edit WhatsApp template' : 'Add WhatsApp template'}
                </h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="name" value="Display name" />
                    <TextInput id="name" className="block w-full" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="template_id" value="Template ID (UUID)" />
                    <TextInput id="template_id" className="block w-full" placeholder="7c1a2e2a-..." value={form.data.template_id} onChange={(e) => form.setData('template_id', e.target.value)} />
                    <p className="form-hint">Create and approve the template in your provider portal, then paste its ID here.</p>
                    <InputError message={form.errors.template_id} />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="form-field">
                        <InputLabel htmlFor="params_count" value="Body variables count" />
                        <TextInput id="params_count" type="number" min="0" className="block w-full" value={form.data.params_count} onChange={(e) => form.setData('params_count', e.target.value)} />
                        <InputError message={form.errors.params_count} />
                    </div>
                    <label className="form-check mt-6">
                        <input type="checkbox" className="form-check-input" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                        <span>Active</span>
                    </label>
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="preview" value="Preview (optional)" />
                    <textarea id="preview" rows="3" className="form-textarea" value={form.data.preview} onChange={(e) => form.setData('preview', e.target.value)} />
                    <InputError message={form.errors.preview} />
                </div>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>{editing ? 'Save changes' : 'Add template'}</PrimaryButton>
            </div>
        </form>
    );
}

export default function AdminWhatsappTemplatesIndex({ templates }) {
    const [showForm, setShowForm] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const closeForm = () => { setShowForm(false); setEditingItem(null); };
    const confirm = useConfirm();

    const remove = async (item) => {
        if (await confirm({ title: `Remove template "${item.name}"?`, message: 'It can no longer be used for WhatsApp messages.', confirmLabel: 'Remove template' })) {
            router.delete(route('admin.whatsapp-templates.destroy', item.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="WhatsApp Templates" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="ChatCenteredDots" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">WhatsApp Templates</h1>
                        <p className="page-subtitle">Register the approved templates your team can send.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => { setEditingItem(null); setShowForm(true); }}>
                            <Icon name="Plus" size={16} /> Add template
                        </PrimaryButton>
                    </div>
                </div>

                <div className="re-table-wrap">
                    <TableToolbar title="WhatsApp templates" count={templates.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Template ID" /><span>Template ID</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Variables" /><span>Variables</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th>
                                    <th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {templates.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.name}</td>
                                        <td className="text-xs text-muted">{item.template_id}</td>
                                        <td>{item.params_count}</td>
                                        <td><span className={`badge ${item.is_active ? 'badge-success' : 'badge-gray'}`}>{item.is_active ? 'Active' : 'Hidden'}</span></td>
                                        <td className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <button type="button" className="action-btn" onClick={() => { setEditingItem(item); setShowForm(true); }}><Icon name="FileText" size={16} /></button>
                                                <button type="button" className="action-btn hover:!border-danger hover:!text-danger" onClick={() => remove(item)}><Icon name="Tray" size={16} /></button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {templates.data.length === 0 && (
                                    <tr><td colSpan="5"><div className="table-empty"><Icon name="ChatCenteredDots" size={28} className="table-empty-icon" /><p className="table-empty-message">No templates registered.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={templates.links} />
                </div>

                <Modal show={showForm} onClose={closeForm}>
                    {showForm && <TemplateForm item={editingItem} onClose={closeForm} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
