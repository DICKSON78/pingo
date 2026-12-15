import Icon from '@/Components/Icon';
import useContactSearch from '@/hooks/useContactSearch';

export const emptySelection = { all: false, selected: [], excluded: [] };

/**
 * How many contacts a selection covers.
 */
export function selectionCount(selection, contactsTotal) {
    return selection.all ? Math.max(contactsTotal - selection.excluded.length, 0) : selection.selected.length;
}

/**
 * Picks contacts from a server-side, searchable, paged list.
 * "Select all" covers every contact (not just the visible page); unticking one
 * after that records it as an exclusion, so the browser never holds the full list.
 */
export default function ContactPicker({ value, onChange, contactsTotal, error, allowSelectAll = true }) {
    const { search, setSearch, page, setPage, contacts, pagination, loading, error: loadError } = useContactSearch({ limit: 25 });

    const isChecked = (id) => (value.all ? !value.excluded.includes(id) : value.selected.includes(id));

    const toggle = (id) => {
        if (value.all) {
            const excluded = value.excluded.includes(id)
                ? value.excluded.filter((item) => item !== id)
                : [...value.excluded, id];
            onChange({ ...value, excluded });

            return;
        }

        const selected = value.selected.includes(id)
            ? value.selected.filter((item) => item !== id)
            : [...value.selected, id];
        onChange({ ...value, selected });
    };

    const pageIds = contacts.map((contact) => contact.id);
    const pageAllChecked = pageIds.length > 0 && pageIds.every(isChecked);

    const togglePage = () => {
        if (value.all) {
            const excluded = pageAllChecked
                ? [...new Set([...value.excluded, ...pageIds])]
                : value.excluded.filter((id) => !pageIds.includes(id));
            onChange({ ...value, excluded });

            return;
        }

        const selected = pageAllChecked
            ? value.selected.filter((id) => !pageIds.includes(id))
            : [...new Set([...value.selected, ...pageIds])];
        onChange({ ...value, selected });
    };

    const count = selectionCount(value, contactsTotal);

    return (
        <div className="space-y-2">
            <div className="relative">
                <Icon name="MagnifyingGlass" size={16} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted" />
                <input
                    type="search"
                    className="form-input with-icon w-full"
                    placeholder="Search by name or number"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    aria-label="Search contacts"
                />
            </div>

            <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span className="text-muted">
                    {count.toLocaleString()} of {contactsTotal.toLocaleString()} selected
                </span>
                <div className="flex gap-3">
                    {allowSelectAll && !value.all && contactsTotal > 0 && (
                        <button type="button" className="text-link" onClick={() => onChange({ all: true, selected: [], excluded: [] })}>
                            Select all {contactsTotal.toLocaleString()}
                        </button>
                    )}
                    {(value.all || value.selected.length > 0) && (
                        <button type="button" className="text-link text-link-muted" onClick={() => onChange(emptySelection)}>
                            Clear
                        </button>
                    )}
                </div>
            </div>

            <div className="max-h-64 overflow-y-auto rounded-inner border border-border" aria-busy={loading}>
                {contacts.length > 0 && (
                    <label className="form-check border-b border-border bg-tint px-3 py-2 text-xs font-semibold">
                        <input type="checkbox" className="form-check-input" checked={pageAllChecked} onChange={togglePage} />
                        <span>This page</span>
                    </label>
                )}
                <div className="space-y-2 p-3">
                    {loadError && <p className="text-sm text-danger">{loadError}</p>}
                    {!loadError && !loading && contacts.length === 0 && (
                        <p className="text-sm text-muted">{search ? 'No contacts match your search.' : 'No contacts yet.'}</p>
                    )}
                    {loading && contacts.length === 0 && <p className="text-sm text-muted">Loading contacts...</p>}
                    {contacts.map((contact) => (
                        <label key={contact.id} className={`form-check ${loading ? 'opacity-60' : ''}`}>
                            <input
                                type="checkbox"
                                checked={isChecked(contact.id)}
                                onChange={() => toggle(contact.id)}
                                className="form-check-input"
                            />
                            <span className="min-w-0 flex-1 truncate">{contact.name}</span>
                            <span className="text-xs text-muted">{contact.phone_number}</span>
                        </label>
                    ))}
                </div>
            </div>

            {pagination.total_pages > 1 && (
                <div className="flex items-center justify-between text-xs">
                    <button type="button" className="page-btn" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                        Previous
                    </button>
                    <span className="text-muted">
                        Page {pagination.page} of {pagination.total_pages.toLocaleString()}
                    </span>
                    <button type="button" className="page-btn" disabled={page >= pagination.total_pages} onClick={() => setPage(page + 1)}>
                        Next
                    </button>
                </div>
            )}

            {error && <p className="text-sm text-danger">{error}</p>}
        </div>
    );
}
