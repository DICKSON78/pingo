import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

export default function AdminCapitalIndex({ capitals, totalCapital, totalPaidPurchases, pendingPurchasesTotal, walletBalance, pingoCredits }) {
    const form = useForm({ amount: '', note: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post(route('admin.capital.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const remove = (item) => {
        if (window.confirm('Remove this capital entry?')) {
            router.delete(route('admin.capital.destroy', item.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Business Capital" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Wallet" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Business Capital</h1>
                        <p className="page-subtitle">Track the money you have put into the SMS business.</p>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="stat-card tone-primary">
                        <div className="min-w-0 flex-1">
                            <p className="stat-label truncate">Total capital invested</p>
                            <p className="stat-value">{Number(totalCapital).toLocaleString()} TZS</p>
                            <div className="stat-footer">Your own money in the business</div>
                        </div>
                        <div className="stat-icon"><Icon name="Wallet" size={22} /></div>
                    </div>
                    <div className="stat-card tone-info">
                        <div className="min-w-0 flex-1">
                            <p className="stat-label truncate">Customer payments collected</p>
                            <p className="stat-value">{Number(totalPaidPurchases).toLocaleString()} TZS</p>
                            <div className="stat-footer">Paid orders only · {Number(pendingPurchasesTotal).toLocaleString()} TZS still pending</div>
                        </div>
                        <div className="stat-icon"><Icon name="Receipt" size={22} /></div>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile"><Icon name="Phone" size={18} /></span>
                            Real SMS wallet
                        </h3>
                        <button
                            type="button"
                            className="btn-outline btn-xs"
                            onClick={() => router.post(route('admin.capital.sync'), {}, { preserveScroll: true })}
                        >
                            Sync balance
                        </button>
                    </div>
                    <p className="pocket-copy">
                        Provider wallet: <strong>{walletBalance ?? 'unavailable'}</strong> SMS credits ·
                        Pingo wallet: <strong>{pingoCredits}</strong> credits
                    </p>
                    <p className="form-hint">
                        Click sync to replace the Pingo balance with the real wallet balance. SMS are
                        sent from this wallet using your approved sender names.
                    </p>
                </section>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile amber"><Icon name="Plus" size={18} /></span>
                            Record a contribution
                        </h3>
                    </div>
                    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-3">
                        <div className="form-field">
                            <InputLabel htmlFor="amount" value="Amount (TZS)" />
                            <TextInput id="amount" type="number" min="0.01" step="0.01" className="block w-full" placeholder="50000" value={form.data.amount} onChange={(e) => form.setData('amount', e.target.value)} />
                            <InputError message={form.errors.amount} />
                        </div>
                        <div className="form-field sm:col-span-2">
                            <InputLabel htmlFor="note" value="Note (optional)" />
                            <TextInput id="note" className="block w-full" placeholder="Bought SMS credits" value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} />
                            <InputError message={form.errors.note} />
                        </div>
                        <div className="sm:col-span-3">
                            <PrimaryButton type="submit" disabled={form.processing}>Add contribution</PrimaryButton>
                        </div>
                    </form>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="Capital contributions" count={capitals.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Amount" /><span>Amount</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Note" /><span>Note</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Recorded by" /><span>Recorded by</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Date" /><span>Date</span></span></th>
                                    <th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {capitals.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-semibold text-primary-dark">{Number(item.amount).toLocaleString()} TZS</td>
                                        <td>{item.note ?? '—'}</td>
                                        <td>{item.user?.name ?? '—'}</td>
                                        <td className="text-muted">{new Date(item.created_at).toLocaleString()}</td>
                                        <td className="text-right">
                                            <button type="button" className="action-btn hover:!border-danger hover:!text-danger" onClick={() => remove(item)} title="Remove">
                                                <Icon name="Tray" size={16} />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {capitals.data.length === 0 && (
                                    <tr><td colSpan="5"><div className="table-empty"><Icon name="Wallet" size={28} className="table-empty-icon" /><p className="table-empty-message">No contributions recorded.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={capitals.links} />
                </div>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
