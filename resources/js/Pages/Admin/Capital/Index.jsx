import TableToolbar from '@/Components/TableToolbar';
import { useConfirm } from '@/Components/ConfirmDialog';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

export default function AdminCapitalIndex({ capitals, totalCapital, totalPaidPurchases, pendingPurchasesTotal, walletBalance, allocatedCredits = 0, unallocatedCredits, pingoCredits }) {
    const confirm = useConfirm();
    const form = useForm({ amount: '', note: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post(route('admin.capital.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const remove = async (item) => {
        if (await confirm({ title: 'Remove this capital entry?', message: 'The entry is deleted from the capital ledger.', confirmLabel: 'Remove entry' })) {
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
                            disabled={!unallocatedCredits}
                            onClick={() => router.post(route('admin.capital.sync'), {}, { preserveScroll: true })}
                        >
                            Claim unallocated credits
                        </button>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-4">
                        <div className="view-tile">
                            <p className="view-tile-label">Provider account</p>
                            <p className="view-tile-value">{walletBalance === undefined ? 'Loading…' : walletBalance === null ? 'Unavailable' : Number(walletBalance).toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Owned by users</p>
                            <p className="view-tile-value">{Number(allocatedCredits).toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Unallocated</p>
                            <p className="view-tile-value">{unallocatedCredits === undefined ? 'Loading…' : unallocatedCredits === null ? 'Unavailable' : Number(unallocatedCredits).toLocaleString()}</p>
                        </div>
                        <div className="view-tile">
                            <p className="view-tile-label">Your wallet</p>
                            <p className="view-tile-value">{Number(pingoCredits).toLocaleString()}</p>
                        </div>
                    </div>
                    {walletBalance != null && allocatedCredits > walletBalance && (
                        <div className="notice error mt-4">
                            <Icon name="WarningCircle" size={16} />
                            <span>
                                Users hold {(allocatedCredits - walletBalance).toLocaleString()} more credits than the provider account has.
                                Top up the provider account so every user's credits can be sent.
                            </span>
                        </div>
                    )}
                    <p className="form-hint mt-3">
                        Every credit in a user's wallet is backed by an SMS in the provider account. Credits customers bought are
                        theirs alone. Only unallocated SMS, the ones no user owns, can be claimed by you or given out as top-ups.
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
                                        <td>{item.note ?? 'No note'}</td>
                                        <td>{item.user?.name ?? 'Unknown'}</td>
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
