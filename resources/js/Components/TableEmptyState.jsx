import Icon from '@/Components/Icon';

export default function TableEmptyState({ colSpan = 1, message = 'No records found', icon = 'Tray', children }) {
    return (
        <tr>
            <td colSpan={colSpan}>
                <div className="table-empty">
                    <Icon name={icon} size={28} className="table-empty-icon" />
                    <p className="table-empty-message">{message}</p>
                    {children}
                </div>
            </td>
        </tr>
    );
}
