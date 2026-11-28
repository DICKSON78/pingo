import Pagination from '@/Components/Pagination';
import TableEmptyState from '@/Components/TableEmptyState';
import TableIcon from '@/Components/TableIcon';
import TableToolbar from '@/Components/TableToolbar';

export default function DataTable({
    title,
    count,
    columns,
    rows,
    links,
    search,
    onSearch,
    searchPlaceholder,
    emptyMessage = 'No records found',
    emptyIcon = 'Tray',
    emptyAction,
}) {
    return (
        <div className="re-table-wrap">
            <TableToolbar
                title={title}
                count={count}
                search={search}
                onSearch={onSearch}
                placeholder={searchPlaceholder}
            />
            <div className="overflow-x-auto">
                <table className="re-table">
                    <thead>
                        <tr>
                            {columns.map((column) => (
                                <th key={column.label} className={column.className}>
                                    <span className="table-col">
                                        <TableIcon label={column.label} name={column.icon} />
                                        <span>{column.label}</span>
                                    </span>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row, index) => (
                            <tr key={row.id ?? index}>
                                {columns.map((column) => (
                                    <td key={column.label} className={column.className} title={column.title ? column.title(row) : undefined}>
                                        <div className="table-cell-content">
                                            <TableIcon label={column.label} name={column.icon} />
                                            <span className="min-w-0">{column.render ? column.render(row) : row[column.key]}</span>
                                        </div>
                                    </td>
                                ))}
                            </tr>
                        ))}
                        {rows.length === 0 && (
                            <TableEmptyState colSpan={columns.length} message={emptyMessage} icon={emptyIcon}>
                                {emptyAction}
                            </TableEmptyState>
                        )}
                    </tbody>
                </table>
            </div>
            <Pagination links={links} />
        </div>
    );
}
