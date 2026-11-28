import Icon from '@/Components/Icon';

export default function TableToolbar({ title, count, search, onSearch, placeholder }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-6 py-4">
            <div>
                <h2 className="font-semibold text-ink">{title}</h2>
                <p className="text-xs text-muted">
                    {count} {count === 1 ? 'record' : 'records'} in this module
                </p>
            </div>
            {onSearch && (
                <div className="relative w-full sm:w-72">
                    <Icon name="MagnifyingGlass" size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                    <input
                        className="form-input py-2 pl-9"
                        placeholder={placeholder ?? `Search ${String(title).toLowerCase()}...`}
                        value={search ?? ''}
                        onChange={(event) => onSearch(event.target.value)}
                    />
                </div>
            )}
        </div>
    );
}
