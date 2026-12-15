import Icon from '@/Components/Icon';
import PillTabs from '@/Components/PillTabs';
import Pagination from '@/Components/Pagination';
import SmsStatusBadge from '@/Components/SmsStatusBadge';
import TableIcon from '@/Components/TableIcon';
import TableToolbar from '@/Components/TableToolbar';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const STATUS_LABELS = { pending: 'Pending', paid: 'Paid', failed: 'Failed', canceled: 'Canceled' };

function tzs(value) {
    return `TSh ${Number(value).toLocaleString()}`;
}

export default function AdminPurchasesIndex({ purchases, filters, totals, statusCounts }) {
    const [search, setSearch] = useState(filters.search ?? '');

    const visit = (params) => {
        router.get(route('admin.purchases.index'), { status: filters.status || undefined, search: search || undefined, ...params }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (search === (filters.search ?? '')) {
            return undefined;
        }
        const timer = setTimeout(() => visit({ search: search || undefined, page: undefined }), 300);

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const cards = [
        { label: 'Payments received', value: tzs(totals.paidAmount), footer: `${totals.paidCount.toLocaleString()} paid orders · ${tzs(totals.paidThisMonth)} this month`, icon: 'Wallet', tone: 'tone-primary' },
        { label: 'SMS sold', value: totals.paidSms.toLocaleString(), footer: `${totals.buyers.toLocaleString()} paying customer(s)`, icon: 'ChatCircleDots', tone: 'tone-info' },
        { label: 'Awaiting payment', value: tzs(totals.pendingAmount), footer: `${totals.pendingCount.toLocaleString()} pending order(s)`, icon: 'Clock', tone: 'tone-warning' },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Purchases" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Receipt" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Purchases</h1>
                        <p className="page-subtitle">Every credit purchase made by every Pingo customer.</p>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {cards.map((card) => (
                        <div key={card.label} className={`stat-card ${card.tone}`}>
                            <div className="min-w-0 flex-1">
                                <p className="stat-label truncate">{card.label}</p>
                                <p className="stat-value">{card.value}</p>
                                <div className="stat-footer">{card.footer}</div>
                            </div>
                            <div className="stat-icon"><Icon name={card.icon} size={22} /></div>
                        </div>
                    ))}
                </div>

                <div className="re-table-wrap">
                    <TableToolbar
                        title="All purchases"
                        count={purchases.total}
                        search={search}
                        onSearch={setSearch}
                        placeholder="Search customer, email, phone or reference..."
                    />
                    <div className="px-6 pt-4">
                        <PillTabs
                            label="Filter by status"
                            value={filters.status ?? null}
                            onChange={(value) => visit({ status: value ?? undefined, page: undefined })}
                            items={[
                                { value: null, label: 'All', count: Object.values(statusCounts).reduce((total, count) => total + Number(count), 0) },
                                ...Object.entries(STATUS_LABELS).map(([value, label]) => ({ value, label, count: statusCounts[value] ?? 0 })),
                            ]}
                        />
                    </div>
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Date" /><span>Date</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Customer" /><span>Customer</span></span></th>
                                    <th><span className="table-col"><TableIcon label="SMS" /><span>SMS</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Amount" /><span>Amount</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Phone" /><span>Paid from</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Reference" /><span>Reference</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {purchases.data.map((purchase) => (
                                    <tr key={purchase.id}>
                                        <td className="whitespace-nowrap text-muted">{new Date(purchase.created_at).toLocaleString()}</td>
                                        <td>
                                            <p className="font-medium">{purchase.buyer_name}</p>
                                            <p className="text-xs text-muted">
                                                {purchase.buyer_email}
                                                {purchase.account_deleted && ' · account deleted'}
                                            </p>
                                        </td>
                                        <td>
                                            <p className="font-semibold">{Number(purchase.quantity).toLocaleString()}</p>
                                            <p className="text-xs text-muted">{purchase.bundle_name}</p>
                                        </td>
                                        <td className="whitespace-nowrap font-semibold">{tzs(purchase.amount)}</td>
                                        <td>
                                            <SmsStatusBadge status={purchase.status === 'paid' ? 'delivered' : purchase.status === 'canceled' ? 'draft' : purchase.status} label={STATUS_LABELS[purchase.status]} />
                                            {purchase.failure_reason && <p className="mt-1 max-w-xs text-xs text-muted">{purchase.failure_reason}</p>}
                                        </td>
                                        <td className="text-muted">{purchase.phone_number ?? ''}</td>
                                        <td className="text-xs text-muted">{purchase.reference ?? ''}</td>
                                    </tr>
                                ))}
                                {purchases.data.length === 0 && (
                                    <tr>
                                        <td colSpan="7">
                                            <div className="table-empty">
                                                <Icon name="Receipt" size={28} className="table-empty-icon" />
                                                <p className="table-empty-message">No purchases match.</p>
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={purchases.links} />
                </div>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
