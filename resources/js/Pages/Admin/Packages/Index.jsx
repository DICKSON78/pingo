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

function PackageForm({ item, onClose }) {
    const editing = Boolean(item);
    const form = useForm({
        name: item?.name ?? '',
        credits: item?.credits ?? 100,
        price: item?.price ?? 2000,
        is_active: item?.is_active ?? true,
        sort_order: item?.sort_order ?? 0,
    });

    const submit = (event) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (editing) {
            form.put(route('admin.packages.update', item.id), options);
        } else {
            form.post(route('admin.packages.store'), options);
        }
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile amber"><Icon name="Tag" size={18} /></span>
                    {editing ? 'Edit package' : 'New package'}
                </h3>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="form-field">
                    <InputLabel htmlFor="name" value="Package name" />
                    <TextInput id="name" className="block w-full" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} autoFocus />
                    <InputError message={form.errors.name} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="credits" value="SMS credits" />
                    <TextInput id="credits" type="number" min="1" className="block w-full" value={form.data.credits} onChange={(e) => form.setData('credits', e.target.value)} />
                    <InputError message={form.errors.credits} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="price" value="Price (TZS)" />
                    <TextInput id="price" type="number" min="0" step="0.01" className="block w-full" value={form.data.price} onChange={(e) => form.setData('price', e.target.value)} />
                    <InputError message={form.errors.price} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="sort_order" value="Sort order" />
                    <TextInput id="sort_order" type="number" min="0" className="block w-full" value={form.data.sort_order} onChange={(e) => form.setData('sort_order', e.target.value)} />
                    <InputError message={form.errors.sort_order} />
                </div>
            </div>
            <label className="form-check mt-4">
                <input type="checkbox" className="form-check-input" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                <span>Show this package to customers</span>
            </label>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>{editing ? 'Save changes' : 'Create package'}</PrimaryButton>
            </div>
        </form>
    );
}

function TierForm({ tier }) {
    const form = useForm({
        min_quantity: tier.min_quantity,
        max_quantity: tier.max_quantity ?? '',
        price_per_sms: tier.price_per_sms,
        sort_order: tier.sort_order,
    });

    const submit = (event) => {
        event.preventDefault();

        form.patch(route('admin.tiers.update', tier.id), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="grid items-end gap-2 sm:grid-cols-5">
            <div className="form-field">
                <InputLabel value="From" />
                <TextInput type="number" min="1" className="block w-full" value={form.data.min_quantity} onChange={(e) => form.setData('min_quantity', e.target.value)} />
                <InputError message={form.errors.min_quantity} />
            </div>
            <div className="form-field">
                <InputLabel value="To (blank = ∞)" />
                <TextInput type="number" min="1" className="block w-full" value={form.data.max_quantity} onChange={(e) => form.setData('max_quantity', e.target.value)} />
                <InputError message={form.errors.max_quantity} />
            </div>
            <div className="form-field">
                <InputLabel value="TZS / SMS" />
                <TextInput type="number" min="0.01" step="0.01" className="block w-full" value={form.data.price_per_sms} onChange={(e) => form.setData('price_per_sms', e.target.value)} />
                <InputError message={form.errors.price_per_sms} />
            </div>
            <div className="form-field">
                <InputLabel value="Order" />
                <TextInput type="number" min="0" className="block w-full" value={form.data.sort_order} onChange={(e) => form.setData('sort_order', e.target.value)} />
            </div>
            <PrimaryButton type="submit" className="mb-0" disabled={form.processing}>Save</PrimaryButton>
        </form>
    );
}

export default function AdminPackagesIndex({ packages, tiers }) {
    const [showForm, setShowForm] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const closeForm = () => { setShowForm(false); setEditingItem(null); };
    const confirm = useConfirm();

    const remove = async (item) => {
        if (await confirm({ title: `Delete the package "${item.name}"?`, message: 'Customers will no longer see it on the Buy Credits page. Past purchases are kept.', confirmLabel: 'Delete package' })) {
            router.delete(route('admin.packages.destroy', item.id), { preserveScroll: true });
        }
    };

    const toggle = (item) => {
        router.put(route('admin.packages.update', item.id), {
            name: item.name,
            credits: item.credits,
            price: item.price,
            sort_order: item.sort_order,
            is_active: !item.is_active,
        }, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout>
            <Head title="SMS Packages" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile amber"><Icon name="Tag" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">SMS Packages</h1>
                        <p className="page-subtitle">Create and price the bundles your customers buy.</p>
                    </div>
                    <div className="page-header-actions">
                        <PrimaryButton onClick={() => { setEditingItem(null); setShowForm(true); }}>
                            <Icon name="Plus" size={16} /> New package
                        </PrimaryButton>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile"><Icon name="Lightning" size={18} /></span>
                            Volume pricing tiers
                        </h3>
                        <span className="section-label">Used for custom amounts</span>
                    </div>
                    <div className="space-y-3">
                        {(tiers ?? []).map((tier) => (
                            <TierForm key={tier.id} tier={tier} />
                        ))}
                        {(tiers ?? []).length === 0 && (
                            <p className="text-sm text-muted">No pricing tiers yet.</p>
                        )}
                    </div>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="SMS packages" count={packages.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Name" /><span>Name</span></span></th>
                                    <th><span className="table-col"><TableIcon label="SMS credits" /><span>SMS credits</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Price" /><span>Price</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Order" /><span>Order</span></span></th>
                                    <th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {packages.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.name}</td>
                                        <td>{Number(item.credits).toLocaleString()}</td>
                                        <td>{Number(item.price).toLocaleString()} TZS</td>
                                        <td>
                                            <span className={`badge ${item.is_active ? 'badge-success' : 'badge-gray'}`}>
                                                {item.is_active ? 'Active' : 'Hidden'}
                                            </span>
                                        </td>
                                        <td>{item.sort_order}</td>
                                        <td className="text-right">
                                            <div className="flex justify-end gap-2">
                                                <button type="button" className="action-btn" title="Edit" onClick={() => { setEditingItem(item); setShowForm(true); }}>
                                                    <Icon name="FileText" size={16} />
                                                </button>
                                                <button type="button" className="action-btn" title={item.is_active ? 'Hide' : 'Activate'} onClick={() => toggle(item)}>
                                                    <Icon name="Check" size={16} />
                                                </button>
                                                <button type="button" className="action-btn hover:!border-danger hover:!text-danger" title="Delete" onClick={() => remove(item)}>
                                                    <Icon name="Tray" size={16} />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {packages.data.length === 0 && (
                                    <tr><td colSpan="6"><div className="table-empty"><Icon name="Tag" size={28} className="table-empty-icon" /><p className="table-empty-message">No packages yet.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={packages.links} />
                </div>

                <Modal show={showForm} onClose={closeForm}>
                    {showForm && <PackageForm item={editingItem} onClose={closeForm} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
