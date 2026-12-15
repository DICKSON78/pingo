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

export default function VoiceOtpIndex({ otps, creditsPerCall = 0 }) {
    const form = useForm({ to: '', code: '', lang: 'sw' });

    const submit = (event) => {
        event.preventDefault();
        form.post(route('voice.otp.send'), {
            preserveScroll: true,
            onSuccess: () => form.reset('code'),
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Voice OTP" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Phone" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Voice OTP</h1>
                        <p className="page-subtitle">Call a number and hear a one-time code spoken.</p>
                    </div>
                </div>

                <section className="card">
                    <div className="card-header">
                        <h3 className="card-title"><span className="icon-tile amber"><Icon name="Lightning" size={18} /></span> Call with code</h3>
                    </div>
                    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                        <div className="form-field">
                            <InputLabel htmlFor="voice_to" value="Phone number" />
                            <TextInput id="voice_to" className="block w-full" placeholder="0712345678" value={form.data.to} onChange={(e) => form.setData('to', e.target.value)} />
                            <InputError message={form.errors.to} />
                        </div>
                        <div className="form-field">
                            <InputLabel htmlFor="voice_code" value="Code to speak (4 to 10 digits)" />
                            <TextInput id="voice_code" inputMode="numeric" className="block w-full tracking-[4px]" placeholder="482913" value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                            <InputError message={form.errors.code} />
                        </div>
                        <div className="form-field">
                            <InputLabel htmlFor="voice_lang" value="Language" />
                            <select id="voice_lang" className="form-select" value={form.data.lang} onChange={(e) => form.setData('lang', e.target.value)}>
                                <option value="sw">Swahili</option>
                                <option value="en">English</option>
                            </select>
                            <InputError message={form.errors.lang} />
                        </div>
                        <div className="flex items-end">
                            <PrimaryButton type="submit" disabled={form.processing}>Start voice OTP</PrimaryButton>
                        </div>
                    </form>
                    <p className="form-hint mt-3">
                        {creditsPerCall > 0 && `Each call costs ${creditsPerCall} credits, refunded when the network reports the call as free. `}
                        Calls go to Tanzanian (+255) numbers only. The spoken code is never stored or logged. Check the call result below.
                    </p>
                </section>

                <div className="re-table-wrap">
                    <TableToolbar title="Voice OTP calls" count={otps.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="Phone" /><span>Phone</span></span></th><th><span className="table-col"><TableIcon label="Call ID" /><span>Call ID</span></span></th><th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th><th><span className="table-col"><TableIcon label="Result" /><span>Result</span></span></th><th className="text-right"><span className="table-col"><TableIcon label="Actions" /><span>Actions</span></span></th></tr>
                            </thead>
                            <tbody>
                                {otps.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.phone_number}</td>
                                        <td className="text-xs text-muted">{item.call_id ?? 'None'}</td>
                                        <td><span className="badge badge-primary">{item.status}</span></td>
                                        <td>{item.result ?? 'Pending'}</td>
                                        <td className="text-right">
                                            <button type="button" className="btn-outline btn-xs" onClick={() => router.post(route('voice.otp.status', item.id), {}, { preserveScroll: true })}>
                                                Check status
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {otps.data.length === 0 && (
                                    <tr><td colSpan="5"><div className="table-empty"><Icon name="Phone" size={28} className="table-empty-icon" /><p className="table-empty-message">No voice OTP calls yet.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={otps.links} />
                </div>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
