import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

export default function VoiceOptOuts({ numbers }) {
    const form = useForm({ number: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post(route('voice.opt-outs.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Voice Opt-outs" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Shield" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Voice Opt-outs</h1>
                        <p className="page-subtitle">Numbers that must never receive a voice call-out.</p>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile amber"><Icon name="Plus" size={18} /></span> Add a number</h3>
                    </div>
                    <form onSubmit={submit} className="flex flex-wrap items-end gap-3">
                        <div className="form-field flex-1">
                            <InputLabel htmlFor="optout_number" value="Phone number" />
                            <TextInput id="optout_number" className="block w-full" placeholder="0712345678" value={form.data.number} onChange={(e) => form.setData('number', e.target.value)} />
                            <InputError message={form.errors.number} />
                        </div>
                        <PrimaryButton type="submit" disabled={form.processing}>Add</PrimaryButton>
                    </form>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="Opt-out numbers" count={numbers.length} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead><tr><th><span className="table-col"><TableIcon label="Phone number" /><span>Phone number</span></span></th><th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th></tr></thead>
                            <tbody>
                                {numbers.map((item) => {
                                    const number = typeof item === 'string' ? item : item.number;
                                    return (
                                        <tr key={number}>
                                            <td className="font-medium">{number}</td>
                                            <td className="text-right">
                                                <button type="button" className="btn-outline btn-xs" onClick={() => router.delete(route('voice.opt-outs.destroy', number), {}, { preserveScroll: true })}>
                                                    Allow calls
                                                </button>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {numbers.length === 0 && (
                                    <tr><td colSpan="2"><div className="table-empty"><Icon name="Shield" size={28} className="table-empty-icon" /><p className="table-empty-message">No opt-outs recorded.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
