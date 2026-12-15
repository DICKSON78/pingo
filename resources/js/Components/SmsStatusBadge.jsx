const styles = {
    sent: 'badge badge-primary',
    delivered: 'badge badge-success',
    undelivered: 'badge badge-danger',
    sending: 'badge badge-warning',
    unknown: 'badge badge-gray',
    failed: 'badge badge-danger',
    partially_failed: 'badge badge-danger',
    pending: 'badge badge-warning',
    draft: 'badge badge-gray',
    scheduled: 'badge badge-warning',
    queued: 'badge badge-warning',
    processing: 'badge badge-warning',
};

export default function SmsStatusBadge({ status, label: providedLabel }) {
    const label = providedLabel ?? String(status ?? '')
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());

    return <span className={styles[status] ?? 'badge badge-gray'}>{label}</span>;
}
