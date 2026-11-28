const styles = {
    sent: 'badge badge-success',
    failed: 'badge badge-danger',
    partially_failed: 'badge badge-danger',
    pending: 'badge badge-warning',
    draft: 'badge badge-gray',
    scheduled: 'badge badge-warning',
    queued: 'badge badge-warning',
    processing: 'badge badge-warning',
};

export default function SmsStatusBadge({ status }) {
    const label = String(status ?? '')
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());

    return <span className={styles[status] ?? 'badge badge-gray'}>{label}</span>;
}
