import TableToolbar from '@/Components/TableToolbar';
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
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';

function TopUpForm({ user, onClose }) {
    const form = useForm({ amount: 100, description: '' });

    const submit = (event) => {
        event.preventDefault();

        form.post(route('admin.users.top-up', user.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile"><Icon name="Wallet" size={18} /></span>
                    Add credits to {user.name}
                </h3>
            </div>
            <div className="notice mb-5">
                <Icon name="Info" size={18} />
                <span>Current balance: <strong>{user.credits}</strong> credits</span>
            </div>
            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="amount" value="Credits to add" />
                    <TextInput
                        id="amount"
                        type="number"
                        min="1"
                        max="1000000"
                        className="block w-full"
                        value={form.data.amount}
                        onChange={(event) => form.setData('amount', event.target.value)}
                        autoFocus
                    />
                    <InputError message={form.errors.amount} />
                </div>
                <div className="form-field">
                    <InputLabel htmlFor="description" value="Description (optional)" />
                    <TextInput
                        id="description"
                        className="block w-full"
                        placeholder="Invoice #123"
                        value={form.data.description}
                        onChange={(event) => form.setData('description', event.target.value)}
                    />
                    <InputError message={form.errors.description} />
                </div>
            </div>
            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing}>Add credits</PrimaryButton>
            </div>
        </form>
    );
}

function ProviderIdForm({ user }) {
    const form = useForm({ provider_customer_id: user.provider_customer_id ?? '' });

    const submit = (event) => {
        event.preventDefault();

        form.patch(route('admin.users.provider', user.id), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="flex items-center gap-1">
            <input
                className="form-input w-40 px-2 py-1 text-xs"
                placeholder="Provider customer ID"
                value={form.data.provider_customer_id}
                onChange={(event) => form.setData('provider_customer_id', event.target.value)}
            />
            <button type="submit" className="btn-outline btn-xs" disabled={form.processing}>
                Save
            </button>
        </form>
    );
}

export default function AdminUsersIndex({ users }) {
    const [topUpUser, setTopUpUser] = useState(null);

    return (
        <AuthenticatedLayout>
            <Head title="Admin - Customers" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="UsersThree" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Customers</h1>
                        <p className="page-subtitle">Manage SMS credits for every customer.</p>
                    </div>
                </div>

                <div className="notice">
                    <Icon name="GearSix" size={18} />
                    <span>Administrator area — credit top-ups are recorded in the customer's transaction history.</span>
                </div>

                <div className="re-table-wrap">
                    <TableToolbar title="Customers" count={users.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Customer" /><span>Customer</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Credits" /><span>Credits</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Provider customer ID" /><span>Provider customer ID</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Campaigns" /><span>Campaigns</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Contacts" /><span>Contacts</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Joined" /><span>Joined</span></span></th>
                                    <th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td>
                                            <p className="font-medium">{user.name}</p>
                                            <p className="text-xs text-muted">{user.email}</p>
                                        </td>
                                        <td className="font-semibold text-primary-dark">{user.credits}</td>
                                        <td><ProviderIdForm user={user} /></td>
                                        <td>{user.messages_count}</td>
                                        <td>{user.contacts_count}</td>
                                        <td className="text-muted">{new Date(user.created_at).toLocaleDateString()}</td>
                                        <td className="text-right">
                                            <button type="button" className="btn-primary btn-xs" onClick={() => setTopUpUser(user)}>
                                                Top up
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={users.links} />
                </div>

                <Modal show={Boolean(topUpUser)} onClose={() => setTopUpUser(null)}>
                    {topUpUser && <TopUpForm user={topUpUser} onClose={() => setTopUpUser(null)} />}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
