import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

function RateForm({ rate }) {
    const form = useForm({
        credits_per_unit: rate.credits_per_unit,
        unit_seconds: rate.unit_seconds ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        form.put(route('admin.pricing.update', rate.channel), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="grid items-end gap-3 border-b border-border pb-4 last:border-b-0 sm:grid-cols-4">
            <div className="sm:col-span-1">
                <p className="font-semibold text-ink">{rate.label}</p>
                <p className="text-xs text-muted">{rate.unit}</p>
            </div>
            <div className="form-field">
                <InputLabel htmlFor={`credits-${rate.channel}`} value="Credits" />
                <TextInput
                    id={`credits-${rate.channel}`}
                    type="number"
                    min="0"
                    className="block w-full"
                    value={form.data.credits_per_unit}
                    onChange={(event) => form.setData('credits_per_unit', event.target.value)}
                />
                <InputError message={form.errors.credits_per_unit} />
            </div>
            <div className="form-field">
                {rate.unit_seconds !== null && (
                    <>
                        <InputLabel htmlFor={`seconds-${rate.channel}`} value="Billed block (seconds)" />
                        <TextInput
                            id={`seconds-${rate.channel}`}
                            type="number"
                            min="1"
                            className="block w-full"
                            value={form.data.unit_seconds}
                            onChange={(event) => form.setData('unit_seconds', event.target.value)}
                        />
                        <InputError message={form.errors.unit_seconds} />
                    </>
                )}
            </div>
            <PrimaryButton type="submit" disabled={form.processing || !form.isDirty}>Save</PrimaryButton>
        </form>
    );
}

export default function AdminPricingIndex({ rates, metered }) {
    return (
        <AuthenticatedLayout>
            <Head title="Channel pricing" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Receipt" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Channel pricing</h1>
                        <p className="page-subtitle">How many credits each channel costs customers. Changes apply to the next send.</p>
                    </div>
                </div>

                {!metered && (
                    <div className="notice">
                        <Icon name="Info" size={16} />
                        <span>
                            Metered billing is off (BILLING_METERED=false): every SMS costs one credit and passcodes and voice are free.
                            These prices take effect when it is switched on.
                        </span>
                    </div>
                )}

                <section className="card space-y-4">
                    {rates.map((rate) => (
                        <RateForm key={rate.channel} rate={rate} />
                    ))}
                </section>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
