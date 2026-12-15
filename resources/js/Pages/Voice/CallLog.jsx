import TableToolbar from '@/Components/TableToolbar';
import TableIcon from '@/Components/TableIcon';
import Icon from '@/Components/Icon';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function VoiceCallLog({ calls }) {
    return (
        <AuthenticatedLayout>
            <Head title="Call Log" />

            <div className="space-y-6">
                <div className="page-heading">
                    <span className="icon-tile"><Icon name="Clock" size={20} /></span>
                    <div className="min-w-0">
                        <h1 className="page-title">Call Log</h1>
                        <p className="page-subtitle">Recent voice calls on your account.</p>
                    </div>
                </div>

                <div className="re-table-wrap">
                    <TableToolbar title="Call log" count={calls?.length ?? 0} />
                    <div className="overflow-x-auto">
                        <table className="re-table">
                            <thead>
                                <tr><th><span className="table-col"><TableIcon label="From" /><span>From</span></span></th><th><span className="table-col"><TableIcon label="To" /><span>To</span></span></th><th><span className="table-col"><TableIcon label="Type" /><span>Type</span></span></th><th><span className="table-col"><TableIcon label="Result" /><span>Result</span></span></th><th><span className="table-col"><TableIcon label="Duration" /><span>Duration</span></span></th><th><span className="table-col"><TableIcon label="Charged" /><span>Charged</span></span></th><th><span className="table-col"><TableIcon label="Started" /><span>Started</span></span></th></tr>
                            </thead>
                            <tbody>
                                {calls === undefined && (
                                    <tr><td colSpan="7"><div className="table-empty"><Icon name="CircleNotch" size={24} className="table-empty-icon animate-spin" /><p className="table-empty-message">Loading calls…</p></div></td></tr>
                                )}
                                {(calls ?? []).map((item) => (
                                    <tr key={item.id}>
                                        <td className="font-medium">{item.from ?? 'Unknown'}</td>
                                        <td>{item.to ?? 'Unknown'}</td>
                                        <td>{item.type ?? 'Unknown'}</td>
                                        <td><span className="badge badge-primary">{item.result ?? 'Pending'}</span></td>
                                        <td>{item.duration_seconds ?? 0}s</td>
                                        <td>{Number(item.charged ?? 0).toLocaleString()} TZS</td>
                                        <td className="text-muted">{item.started_at ? new Date(item.started_at).toLocaleString() : 'Not started'}</td>
                                    </tr>
                                ))}
                                {calls?.length === 0 && (
                                    <tr><td colSpan="7"><div className="table-empty"><Icon name="Phone" size={28} className="table-empty-icon" /><p className="table-empty-message">No voice calls yet.</p></div></td></tr>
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
