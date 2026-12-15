import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function OtpIndex({ requests, senderNames, gatewayConfigured, creditsPerOtp = 0 }) {
    const sendForm = useForm({ phone_number: '', channel: 'sms', brand_name: 'Pingo', sender_name: senderNames?.[0] ?? '', email_address: '' });
    const verifyForm = useForm({ code: '', phone_number: '' });

    const send = (event) => {
        event.preventDefault();
        sendForm.post(route('otp.send'), { preserveScroll: true, onSuccess: () => sendForm.reset('phone_number', 'email_address') });
    };

    const verify = (event) => {
        event.preventDefault();
        verifyForm.post(route('otp.verify'), { preserveScroll: true, onSuccess: () => verifyForm.reset() });
    };

    return (
        <AuthenticatedLayout>
            <Head title="OTP" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Shield" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">OTP</h1>
                        <p className="page-subtitle">Send and verify one-time passcodes.</p>
                    </div>
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <section className="card">
                        <div className="card-header">
                            <h3 className="card-title"><span className="icon-tile"><Icon name="PaperPlaneTilt" size={18} /></span> Send OTP</h3>
                        </div>
                        <form onSubmit={send} className="space-y-4">
                            <div className="form-field">
                                <InputLabel htmlFor="otp_phone" value="Phone number" />
                                <TextInput id="otp_phone" className="block w-full" placeholder="0712345678" value={sendForm.data.phone_number} onChange={(e) => sendForm.setData('phone_number', e.target.value)} />
                                <InputError message={sendForm.errors.phone_number} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="form-field">
                                    <InputLabel htmlFor="otp_channel" value="Channel" />
                                    <select id="otp_channel" className="form-select" value={sendForm.data.channel} onChange={(e) => sendForm.setData('channel', e.target.value)}>
                                        <option value="sms">SMS</option>
                                        <option value="whatsapp">WhatsApp</option>
                                    </select>
                                    <InputError message={sendForm.errors.channel} />
                                </div>
                                <div className="form-field">
                                    <InputLabel htmlFor="otp_sender" value="Sender name" />
                                    <select id="otp_sender" className="form-select" value={sendForm.data.sender_name} onChange={(e) => sendForm.setData('sender_name', e.target.value)}>
                                        <option value="">System sender</option>
                                        {senderNames.map((name) => <option key={name} value={name}>{name}</option>)}
                                    </select>
                                    {!gatewayConfigured && (
                                        <div className="notice error">
                                            <Icon name="WarningCircle" size={16} />
                                            <span>SMS provider is not configured. Set your SMS provider API key in .env to load sender names.</span>
                                        </div>
                                    )}
                                    <InputError message={sendForm.errors.sender_name} />
                                </div>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="form-field">
                                    <InputLabel htmlFor="otp_brand" value="Brand name" />
                                    <TextInput id="otp_brand" className="block w-full" value={sendForm.data.brand_name} onChange={(e) => sendForm.setData('brand_name', e.target.value)} />
                                    <InputError message={sendForm.errors.brand_name} />
                                </div>
                                <div className="form-field">
                                    <InputLabel htmlFor="otp_email" value="Email (optional)" />
                                    <TextInput id="otp_email" type="email" className="block w-full" placeholder="customer@example.com" value={sendForm.data.email_address} onChange={(e) => sendForm.setData('email_address', e.target.value)} />
                                    <InputError message={sendForm.errors.email_address} />
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center gap-3">
                                <PrimaryButton type="submit" disabled={sendForm.processing}>Send OTP</PrimaryButton>
                                <span className="text-xs text-muted">
                                    {creditsPerOtp > 0 ? `${creditsPerOtp} ${creditsPerOtp === 1 ? 'credit' : 'credits'} per passcode, refunded if it cannot be sent.` : 'Passcodes are free.'}
                                </span>
                            </div>
                        </form>
                    </section>

                    <section className="card">
                        <div className="card-header">
                            <h3 className="card-title"><span className="icon-tile amber"><Icon name="Check" size={18} /></span> Verify OTP</h3>
                        </div>
                        <form onSubmit={verify} className="space-y-4">
                            <div className="form-field">
                                <InputLabel htmlFor="verify_phone" value="Phone number" />
                                <TextInput id="verify_phone" className="block w-full" placeholder="0712345678" value={verifyForm.data.phone_number} onChange={(e) => verifyForm.setData('phone_number', e.target.value)} />
                                <InputError message={verifyForm.errors.phone_number} />
                            </div>
                            <div className="form-field">
                                <InputLabel htmlFor="verify_code" value="6-digit code" />
                                <TextInput id="verify_code" inputMode="numeric" maxLength="6" className="block w-full text-center tracking-[6px]" placeholder="000000" value={verifyForm.data.code} onChange={(e) => verifyForm.setData('code', e.target.value)} />
                                <InputError message={verifyForm.errors.code} />
                            </div>
                            <PrimaryButton type="submit" disabled={verifyForm.processing}>Verify code</PrimaryButton>
                        </form>
                    </section>
                </div>

                <div className="re-table-wrap">
                    <TableToolbar title="OTP requests" count={requests.total} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="Phone" /><span>Phone</span></span></th><th><span className="table-col"><TableIcon label="Channel" /><span>Channel</span></span></th><th><span className="table-col"><TableIcon label="Sender" /><span>Sender</span></span></th><th><span className="table-col"><TableIcon label="Status" /><span>Status</span></span></th><th><span className="table-col"><TableIcon label="Date" /><span>Date</span></span></th></tr>
                            </thead>
                            <tbody>
                                {requests.data.map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.phone_number}</td>
                                        <td><span className="badge badge-primary">{item.channel}</span></td>
                                        <td>{item.sender_name ?? 'System'}</td>
                                        <td><span className={`badge ${item.status === 'verified' ? 'badge-success' : 'badge-warning'}`}>{item.status}</span></td>
                                        <td className="text-muted">{new Date(item.created_at).toLocaleString()}</td>
                                    </tr>
                                ))}
                                {requests.data.length === 0 && (
                                    <tr><td colSpan="5"><div className="table-empty"><Icon name="Shield" size={28} className="table-empty-icon" /><p className="table-empty-message">No OTP requests yet.</p></div></td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={requests.links} />
                </div>

                <p className="text-center text-xs text-muted">Powered by Pingo</p>
            </div>
        </AuthenticatedLayout>
    );
}
