const styles = {
    draft: 'badge badge-gray',
    scheduled: 'badge badge-warning',
    queued: 'badge badge-warning',
    processing: 'badge badge-warning',
    sent: 'badge badge-success',
    partially_failed: 'badge badge-danger',
    failed: 'badge badge-danger',
    pending: 'badge badge-gray',
    purchase: 'badge badge-primary',
    sms_sent: 'badge badge-info',
    otp_sent: 'badge badge-info',
    voice_otp: 'badge badge-info',
    voice_call: 'badge badge-info',
    delivered: 'badge badge-success',
    undelivered: 'badge badge-danger',
    sending: 'badge badge-warning',
    unknown: 'badge badge-gray',
    refund: 'badge badge-warning',
    adjustment: 'badge badge-purple',
};

export default function StatusBadge({ status }) {
    const label = String(status ?? '')
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());

    return <span className={styles[status] ?? 'badge badge-gray'}>{label}</span>;
}
