import Icon from '@/Components/Icon';

/**
 * Tabs and filters in the same pill style as the home page navbar.
 *
 * kind="tabs" switches between panels (role="tab"); kind="filter" narrows a list (aria-pressed).
 *
 * @param {{
 *   items: Array<{ value: string|null, label: string, count?: number, icon?: string, id?: string, controls?: string }>,
 *   value: string|null,
 *   onChange: (value: string|null) => void,
 *   label: string,
 *   kind?: 'tabs'|'filter',
 *   size?: 'md'|'sm',
 *   className?: string,
 * }} props
 */
export default function PillTabs({ items, value, onChange, label, kind = 'filter', size = 'md', className = '' }) {
    const isTabs = kind === 'tabs';

    return (
        <div className={`pill-tabs ${size === 'sm' ? 'pill-tabs-sm' : ''} ${className}`} role={isTabs ? 'tablist' : 'group'} aria-label={label}>
            {items.map((item) => {
                const active = item.value === value;

                return (
                    <button
                        key={item.value ?? 'all'}
                        id={item.id}
                        type="button"
                        role={isTabs ? 'tab' : undefined}
                        aria-selected={isTabs ? active : undefined}
                        aria-controls={isTabs ? item.controls : undefined}
                        aria-pressed={isTabs ? undefined : active}
                        className={`pill-tab ${active ? 'is-active' : ''}`}
                        onClick={() => onChange(item.value)}
                    >
                        {item.icon && <Icon name={item.icon} size={size === 'sm' ? 14 : 16} />}
                        {item.label}
                        {item.count !== undefined && <span className="pill-tab-count">{Number(item.count).toLocaleString()}</span>}
                    </button>
                );
            })}
        </div>
    );
}
