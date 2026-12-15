import TableToolbar from '@/Components/TableToolbar';
import { useConfirm } from '@/Components/ConfirmDialog';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function RequestForm({ onClose }) {
    const form = useForm({ name: '', reason: '', is_default: false });

    const submit = (event) => {
        event.preventDefault();
        form.post(route('admin.sender-names.store'), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="Tag" size={18} /></span> Request sender name</h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="sn_name" value="Sender name (max 11 characters)" />
                    <TextInput id="sn_name" className="block w-full" maxLength="11" placeholder="PINGO" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="sn_reason" value="Reason" />
                    <textarea id="sn_reason" rows="3" className="form-textarea" placeholder="Branding for our bulk campaigns" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} />
                    <InputError message={form.errors.reason} />
                </div>
                <label className="form-check">
                    <input type="checkbox" className="form-check-input" checked={form.data.is_default} onChange={(e) => form.setData('is_default', e.target.checked)} />
                    <span>Use as account default</span>
                </label>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>Request name</PrimaryButton>
            </div>
        </form>
    );
}

function EditForm({ item, onClose }) {
    const form = useForm({ name: item.name, is_default: Boolean(item.is_default) });

    const submit = (event) => {
        event.preventDefault();
        form.put(route('admin.sender-names.update', item.id), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="FileText" size={18} /></span> Edit {item.name}</h3>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="edit_name" value="Sender name" />
                    <TextInput id="edit_name" maxLength="11" className="block w-full" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    <InputError message={form.errors.name} />
                </div>
                <label className="form-check">
                    <input type="checkbox" className="form-check-input" checked={form.data.is_default} onChange={(e) => form.setData('is_default', e.target.checked)} />
                    <span>Account default</span>
                </label>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>Save</PrimaryButton>
            </div>
        </form>
    );
}

function AssignForm({ item, customers, onClose }) {
    const selected = (item.users ?? []).map((user) => typeof user === 'string' ? user : user.id);
    const form = useForm({ users: selected });

    const toggle = (id) => {
        const users = form.data.users.includes(id)
            ? form.data.users.filter((value) => value !== id)
            : [...form.data.users, id];
        form.setData('users', users);
    };

    const submit = (event) => {
        event.preventDefault();
        form.patch(route('admin.sender-names.assign', item.id), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title"><span className="icon-tile"><Icon name="UsersThree" size={18} /></span> Assign users to {item.name}</h3>
            </div>
            {customers.length === 0 && (
                <div className="notice error"><Icon name="WarningCircle" size={16} /><span>No Pingo user has a provider customer ID yet. Set one in Admin → Customers.</span></div>
            )}
            <div className="max-h-64 space-y-2 overflow-y-auto rounded-inner border border-border p-3">
                {customers.map((customer) => (
                    <label key={customer.id} className="form-check">
                        <input type="checkbox" className="form-check-input" checked={form.data.users.includes(customer.provider_customer_id)} onChange={() => toggle(customer.provider_customer_id)} />
                        <span className="flex-1">{customer.name}</span>
                        <span className="text-xs text-muted">{customer.provider_customer_id}</span>
                    </label>
                ))}
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>Save assignment</PrimaryButton>
            </div>
        </form>
    );
}

export default function AdminSenderNamesIndex({ senderNames, customers }) {
    const [modal, setModal] = useState(null);
    const close = () => setModal(null);
    const confirm = useConfirm();

    const remove = async (item) => {
        if (await confirm({ title: `Delete sender name "${item.name}"?`, message: 'Customers can no longer send messages under this name.', confirmLabel: 'Delete sender name' })) {
            router.delete(route('admin.sender-names.destroy', item.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Sender Names" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Tag" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Sender Names</h1>
                        <p className="page-subtitle">Request, manage and assign your branded sender names.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => setModal({ type: 'create' })}>
                            <Icon name="Plus" size={16} /> Request name
                        </PrimaryButton>
                    </div>
                </div>

                <div className="re-table-wrap">
                    <TableToolbar title="Sender names" count={senderNames.length} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th><th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th><th><span className="table-col"><TableIcon label="Default" /><span>Default</span></span></th><th><span className="table-col"><TableIcon label="Disabled" /><span>Disabled</span></span></th><th><span className="table-col"><TableIcon label="Users" /><span>Users</span></span></th><th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th></tr>
                            </thead>
                            <tbody>
                                {senderNames.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.name}</td>
                                        <td><span className={`badge ${item.status === 'approved' ? 'badge-success' : 'badge-warning'}`}>{item.status}</span></td>
                                        <td>{item.is_default ? 'Yes' : 'No'}</td>
                                        <td>{item.is_disabled ? 'Yes' : 'No'}</td>
                                        <td>{(item.users ?? []).length}</td>
                                        <td className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <button type="button" className="action-btn" title="Edit" onClick={() => setModal({ type: 'edit', item })}><Icon name="FileText" size={16} /></button>
                                                <button type="button" className="action-btn" title="Assign users" onClick={() => setModal({ type: 'assign', item })}><Icon name="UsersThree" size={16} /></button>
                                                <button type="button" className="action-btn hover:!border-danger hover:!text-danger" title="Delete" onClick={() => remove(item)}><Icon name="Tray" size={16} /></button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {senderNames.length === 0 && (
                                    <tr><td colSpan="6"><div className="table-empty"><Icon name="Tag" size={28} className="table-empty-icon" /><p className="table-empty-message">No sender names available.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <Modal show={Boolean(modal)} onClose={close}>
                    {modal?.type === 'create' && <RequestForm onClose={close} />}
                    {modal?.type === 'edit' && <EditForm item={modal.item} onClose={close} />}
                    {modal?.type === 'assign' && <AssignForm item={modal.item} customers={customers} onClose={close} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
