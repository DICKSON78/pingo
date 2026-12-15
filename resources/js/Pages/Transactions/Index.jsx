import TableIcon from '@/Components/TableIcon';
import { useConfirm } from '@/Components/ConfirmDialog';
import { BrandMark } from '@/Components/BrandLogo';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import StatusBadge from '@/Components/StatusBadge';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function PurchaseForm({ item, gatewayConfigured, onClose }) {
    const form = useForm({
        package_id: item.id,
        customer_phone_number: '',
    });

    const submit = (event) => {
        event.preventDefault();

        form.post(route('credits.packages.store'), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <form onSubmit={submit} className="p-6">
            <div className="card-header">
                <h3 className="card-title">
                    <span className="icon-tile amber"><Icon name="Tag" size={18} /></span>
                    Buy {item.name} package
                </h3>
            </div>

            <div className="notice mb-5">
                <Icon name="Info" size={18} />
                <span>
                    You will receive <strong>{Number(item.credits).toLocaleString()} SMS credits</strong> for{' '}
                    <strong>{Number(item.price).toLocaleString()} TZS</strong>
                </span>
            </div>

            {!gatewayConfigured && (
                <div className="notice error mb-5">
                    <Icon name="WarningCircle" size={18} />
                    <span>Set your SMS provider API key in .env to enable purchases.</span>
                </div>
            )}

            <div className="space-y-4">
                <div className="form-field">
                    <InputLabel htmlFor="customer_phone_number" value="Mobile money number" />
                    <TextInput
                        id="customer_phone_number"
                        className="block w-full"
                        placeholder="0712345678"
                        value={form.data.customer_phone_number}
                        onChange={(event) => form.setData('customer_phone_number', event.target.value)}
                    />
                    <p className="form-hint">M-Pesa, Mixx by Yas, Airtel Money, HaloPesa or any other Tanzanian mobile money wallet. The payment prompt is sent to this number.</p>
                    <InputError message={form.errors.customer_phone_number} />
                </div>
                <InputError message={form.errors.package_id} />
            </div>

            <div className="form-actions -mx-6 -mb-6 mt-6">
                <SecondaryButton type="button" onClick={onClose}>Cancel</SecondaryButton>
                <PrimaryButton disabled={form.processing || !gatewayConfigured}>Buy package</PrimaryButton>
            </div>
        </form>
    );
}

/**
 * Mirrors App\Services\Sms\SmsPricing: whole SMS, rounded down, at the tier's price,
 * so the phone prompt is exactly quantity x price and never more than was typed.
 */
function resolveAmount(amount, tiers, minAmount) {
    const budget = Number(amount);

    if (!budget || budget < minAmount) {
        return null;
    }

    const sorted = [...tiers].sort((a, b) => b.min_quantity - a.min_quantity);

    for (const tier of sorted) {
        const rate = Number(tier.price_per_sms);

        if (rate <= 0) {
            continue;
        }

        // The tiny epsilon keeps 2500 / 25 at 100, not 99.999...
        const quantity = Math.floor(budget / rate + 1e-9);

        if (quantity >= 1 && quantity >= tier.min_quantity && (!tier.max_quantity || quantity <= tier.max_quantity)) {
            return { quantity, rate, total: Math.round(quantity * rate * 100) / 100 };
        }
    }

    return null;
}

export default function TransactionsIndex({ transactions, credits, packages, purchases, tiers, minAmount, gatewayConfigured }) {
    const confirm = useConfirm();
    const [selectedPackage, setSelectedPackage] = useState(null);
    const customForm = useForm({ amount: minAmount, customer_phone_number: '' });
    const customPreview = resolveAmount(customForm.data.amount, tiers ?? [], minAmount);

    const submitCustom = (event) => {
        event.preventDefault();

        customForm.post(route('credits.packages.store'), { preserveScroll: true });
    };

    const rows = transactions.data;
    const topUps = rows.reduce((total, row) => total + Math.max(0, row.amount), 0);
    const spent = rows.reduce((total, row) => total + Math.max(0, -row.amount), 0);
    const recentPurchases = purchases ?? [];
    const statusBadge = (status) => ({
        pending: 'badge-warning',
        paid: 'badge-success',
        failed: 'badge-danger',
        canceled: 'badge-gray',
    }[status] ?? 'badge-gray');

    return (
        <AuthenticatedLayout>
            <Head title="Credit history" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Wallet" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Credit history</h1>
                        <p className="page-subtitle">Review your SMS balance and recent activity.</p>
                    </div>
                    <div className="page-header-actions">
                        <Link href={route('messages.create')} className="btn-primary">
                            <Icon name="PaperPlaneTilt" size={16} />
                            Compose SMS
                        </Link>
                    </div>
                </div>

                <div className="pocket-hero">
                    <div className="pocket-intro">
                        <span className="pocket-eyebrow"><Icon name="Wallet" size={14} /> SMS Credits</span>
                        <h2 className="pocket-title">Your SMS wallet</h2>
                        <p className="pocket-copy">
                            Buy a package, top up your balance, and send bulk messages to your
                            contacts. Every recipient costs one credit and failed deliveries are
                            refunded automatically.
                        </p>
                        <div className="pocket-chip-row">
                            <span className="pocket-chip"><Icon name="Check" size={14} /> 1 credit = 1 SMS</span>
                            <span className="pocket-chip"><Icon name="Lightning" size={14} /> Instant delivery</span>
                            <span className="pocket-chip"><Icon name="Receipt" size={14} /> Full history</span>
                        </div>
                        <div className="pocket-sensor-strip">
                            <div><span>Wallet balance</span><strong>{credits} credits</strong></div>
                            <div><span>Credits used (this page)</span><strong>{spent}</strong></div>
                            <div><span>Top-ups (this page)</span><strong>{topUps}</strong></div>
                        </div>
                    </div>

                    <div className="sk3">
                        <div className="sk3-row">
                            <span className="sk3-brand">
                                <BrandMark size="sm" className="ring-2 ring-white/40" />
                                Pingo
                            </span>
                            <span className="sk3-type">SMS Wallet<span>Prepaid</span></span>
                        </div>
                        <div className="sk3-row">
                            <span className="sk3-chip" />
                            <span className="sk3-tap"><Icon name="Phone" size={14} /> Bulk SMS</span>
                        </div>
                        <div className="sk3-num">Pingo Credits</div>
                        <div className="sk3-bottom">
                            <div>
                                <p className="sk3-lbl">Available balance</p>
                                <p className="sk3-val">SMS Credits</p>
                            </div>
                            <div className="sk3-end">
                                <span className="sk3-bal">{credits}</span>
                                <span className="sk3-pill"><b /> ACTIVE</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="pocket-meter-grid">
                    <div className="pocket-meter">
                        <div className="pocket-meter-head"><span>Credits available</span><span>{credits}</span></div>
                        <div className="pocket-meter-track"><div className="pocket-meter-fill" style={{ width: '100%' }} /></div>
                        <span className="pocket-meter-note">Ready for campaigns</span>
                    </div>
                    <div className="pocket-meter">
                        <div className="pocket-meter-head"><span>Credits used</span><span>{spent}</span></div>
                        <div className="pocket-meter-track"><div className="pocket-meter-fill" style={{ width: '60%' }} /></div>
                        <span className="pocket-meter-note">On this page</span>
                    </div>
                    <div className="pocket-meter">
                        <div className="pocket-meter-head"><span>Credits added</span><span>{topUps}</span></div>
                        <div className="pocket-meter-track"><div className="pocket-meter-fill" style={{ width: '40%' }} /></div>
                        <span className="pocket-meter-note">On this page</span>
                    </div>
                </div>

                <div className="pocket-charge-row card">
                    <div>
                        <span>Cost per SMS recipient</span>
                        <strong>1 credit / SMS</strong>
                    </div>
                    <div className="pocket-topup-actions">
                        <Link href={route('messages.create')} className="btn-outline">
                            <Icon name="PaperPlaneTilt" size={16} />
                            Compose SMS
                        </Link>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile"><Icon name="Lightning" size={18} /></span>
                            Buy any amount
                        </h3>
                        <span className="section-label">From {Number(minAmount).toLocaleString()} TZS</span>
                    </div>
                    <p className="pocket-copy mb-4">
                        Enter the amount you want to spend. The more you buy, the cheaper each SMS
                        becomes. Volume pricing applies automatically.
                    </p>

                    <div className="pocket-chip-row">
                        {(tiers ?? []).map((tier) => (
                            <span key={tier.id} className="pocket-chip">
                                {Number(tier.min_quantity).toLocaleString()}
                                {tier.max_quantity ? ` to ${Number(tier.max_quantity).toLocaleString()}` : '+'} SMS ·{' '}
                                <strong>{Number(tier.price_per_sms)} TZS/SMS</strong>
                            </span>
                        ))}
                    </div>

                    <form onSubmit={submitCustom} className="mt-5 grid gap-4 sm:grid-cols-3">
                        <div className="form-field">
                            <InputLabel htmlFor="custom_amount" value="Amount (TZS)" />
                            <TextInput
                                id="custom_amount"
                                type="number"
                                min={minAmount}
                                className="block w-full"
                                placeholder={String(minAmount)}
                                value={customForm.data.amount}
                                onChange={(event) => customForm.setData('amount', event.target.value)}
                            />
                            <InputError message={customForm.errors.amount} />
                        </div>
                        <div className="form-field">
                            <InputLabel htmlFor="custom_phone" value="Mobile money number" />
                            <TextInput
                                id="custom_phone"
                                className="block w-full"
                                placeholder="0712345678"
                                value={customForm.data.customer_phone_number}
                                onChange={(event) => customForm.setData('customer_phone_number', event.target.value)}
                            />
                            <p className="form-hint">M-Pesa, Mixx by Yas, Airtel Money, HaloPesa or any other Tanzanian wallet.</p>
                            <InputError message={customForm.errors.customer_phone_number} />
                        </div>
                        <div className="flex items-end">
                            <PrimaryButton type="submit" className="w-full" disabled={customForm.processing || !customPreview || !gatewayConfigured}>
                                {customPreview ? `Pay TSh ${customPreview.total.toLocaleString()}` : 'Buy SMS'}
                            </PrimaryButton>
                        </div>
                    </form>

                    <div className="pocket-receipt">
                        <Icon name="Info" size={16} />
                        {customPreview ? (
                            <span>
                                You will get <strong>{customPreview.quantity.toLocaleString()} SMS</strong> at{' '}
                                <strong>TSh {customPreview.rate.toLocaleString()}</strong> each. The payment prompt will ask for exactly{' '}
                                <strong>TSh {customPreview.total.toLocaleString()}</strong>
                                {customPreview.total < Number(customForm.data.amount) &&
                                    ` (TSh ${(Number(customForm.data.amount) - customPreview.total).toLocaleString()} less than you typed, because only whole SMS can be bought)`}
                                .
                            </span>
                        ) : (
                            <span>Enter at least {Number(minAmount).toLocaleString()} TZS to see your SMS quantity.</span>
                        )}
                    </div>
                </section>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title">
                            <span className="icon-tile amber"><Icon name="Tag" size={18} /></span>
                            SMS Packages
                        </h3>
                        <span className="section-label">Your packages</span>
                    </div>
                    <p className="pocket-copy mb-4">
                        Choose one of your own packages. Payment is collected through the USSD
                        prompt sent to your phone.
                    </p>

                    {!gatewayConfigured && (
                        <div className="notice error mb-4">
                            <Icon name="WarningCircle" size={18} />
                            <span>The SMS provider API key is not set. Add your key in .env to load live packages.</span>
                        </div>
                    )}

                    {packages.length === 0 ? (
                        <div className="table-empty">
                            <Icon name="Tag" size={28} className="table-empty-icon" />
                            <p className="table-empty-message">No packages available yet.</p>
                        </div>
                    ) : (
                        <div className="sms-package-grid">
                            {packages.map((item) => (
                                <div key={item.id} className="sms-package-card">
                                    <div className="sms-package-top">
                                        <span className="sms-package-badge"><Icon name="PaperPlaneTilt" size={20} /></span>
                                    </div>
                                    <div>
                                        <p className="sms-package-name">{item.name}</p>
                                        <p className="sms-package-count">
                                            {Number(item.credits).toLocaleString()} SMS credits
                                        </p>
                                    </div>
                                    <span className="sms-package-price">{Number(item.price).toLocaleString()} TZS</span>
                                    <PrimaryButton className="btn-xs" onClick={() => setSelectedPackage(item)}>Buy</PrimaryButton>
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="pocket-receipt">
                        <Icon name="Info" size={16} />
                        <span>Credits are added when payment is confirmed. Pending orders are shown below.</span>
                        <span className="badge badge-gray">Reseller</span>
                    </div>
                </section>

                {recentPurchases.length > 0 && (
                    <section className="card">
                        <div className="card-header">
                            <h3 className="card-title">
                                <span className="icon-tile amber"><Icon name="Bell" size={18} /></span>
                                Recent orders
                            </h3>
                        </div>
                        <div className="pocket-pending-list">
                            {recentPurchases.map((purchase) => (
                                <div key={purchase.id} className="pocket-pending-row">
                                    <div className="pocket-pending-main">
                                        <Icon name="Phone" size={18} />
                                        <div>
                                            <strong>{purchase.reference ?? purchase.provider_purchase_id}</strong>
                                            <span>
                                                {Number(purchase.quantity).toLocaleString()} SMS ·{' '}
                                                {Number(purchase.amount).toLocaleString()} TZS ·{' '}
                                                {purchase.status === 'canceled'
                                                    ? (purchase.failure_reason ?? 'Payment canceled')
                                                    : (purchase.customer_phone_number ?? 'Awaiting payment confirmation')}
                                            </span>
                                            {purchase.is_own_account && (
                                                <span className="badge badge-info">Your account · no reseller margin</span>
                                            )}
                                        </div>
                                    </div>
                                    <div className="pocket-pending-actions">
                                        <span className={`badge ${statusBadge(purchase.status)}`}>{purchase.status}</span>
                                        {purchase.status === 'pending' && (
                                            <>
                                                <button
                                                    type="button"
                                                    className="btn-outline btn-xs"
                                                    onClick={() => router.post(route('credits.purchases.check', purchase.id), {}, { preserveScroll: true })}
                                                >
                                                    Check payment
                                                </button>
                                                <button
                                                    type="button"
                                                    className="btn-outline btn-xs"
                                                    onClick={async () => {
                                                        if (await confirm({ title: 'Cancel this order?', message: 'No payment will be taken. If the prompt is still on your phone, just ignore it.', confirmLabel: 'Cancel order', cancelLabel: 'Keep order' })) {
                                                            router.post(route('credits.purchases.cancel', purchase.id), {}, { preserveScroll: true });
                                                        }
                                                    }}
                                                >
                                                    Cancel order
                                                </button>
                                            </>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="re-table-wrap">
                    <div className="card-header px-5 pt-5">
                        <h3 className="card-title">
                            <span className="icon-tile"><Icon name="Receipt" size={18} /></span>
                            Transaction history
                        </h3>
                        <span className="text-xs text-muted">{transactions.total} records</span>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr>
                                    <th><span className="table-col"><TableIcon label="Description" /><span>Description</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Type" /><span>Type</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Amount" /><span>Amount</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Balance after" /><span>Balance after</span></span></th>
                                    <th><span className="table-col"><TableIcon label="Date" /><span>Date</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((transaction) => (
                                    <tr key={transaction.id}>
                                        <td className="font-medium">{transaction.description}</td>
                                        <td><StatusBadge status={transaction.type} /></td>
                                        <td className={`font-semibold ${transaction.amount > 0 ? 'text-primary-dark' : 'text-danger'}`}>
                                            {transaction.amount > 0 ? '+' : ''}{transaction.amount}
                                        </td>
                                        <td>{transaction.balance_after}</td>
                                        <td className="text-muted">{new Date(transaction.created_at).toLocaleString()}</td>
                                    </tr>
                                ))}
                                {rows.length === 0 && (
                                    <tr>
                                        <td colSpan="5">
                                            <div className="table-empty">
                                                <Icon name="Receipt" size={28} className="table-empty-icon" />
                                                <p className="table-empty-message">No credit activity yet.</p>
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={transactions.links} />
                </section>

                <Modal show={Boolean(selectedPackage)} onClose={() => setSelectedPackage(null)}>
                    {selectedPackage && (
                        <PurchaseForm
                            item={selectedPackage}
                            gatewayConfigured={gatewayConfigured}
                            onClose={() => setSelectedPackage(null)}
                        />
                    )}
                </Modal>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
