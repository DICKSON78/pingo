import ApplicationLogo from '@/Components/ApplicationLogo';

const markSizes = {
    sm: 'h-8 w-8 rounded-xl',
    md: 'h-10 w-10 rounded-[14px]',
    lg: 'h-12 w-12 rounded-2xl',
};

const glyphSizes = {
    sm: 'h-4 w-4',
    md: 'h-5 w-5',
    lg: 'h-6 w-6',
};

/**
 * The Pingo icon: a white phone handset on an orange rounded square with a soft orange glow.
 */
export function BrandMark({ size = 'lg', className = '' }) {
    return (
        <span
            className={`grid shrink-0 place-items-center bg-primary text-white shadow-lg shadow-primary/30 ${markSizes[size]} ${className}`}
            aria-hidden="true"
        >
            <ApplicationLogo className={`${glyphSizes[size]} fill-current`} />
        </span>
    );
}

/**
 * The full Pingo logo: the icon followed by the "Pingo" wordmark, with an optional tagline beneath it.
 */
export default function BrandLogo({
    size = 'lg',
    tagline = null,
    className = '',
    markClassName = '',
    nameClassName = 'text-ink',
    taglineClassName = 'text-muted',
}) {
    return (
        <span className={`inline-flex items-center gap-3 ${className}`}>
            <BrandMark size={size} className={markClassName} />
            <span className="leading-tight">
                <span className={`block font-bold tracking-tight ${size === 'sm' ? 'text-base' : 'text-lg'} ${nameClassName}`}>
                    Pingo
                </span>
                {tagline && (
                    <span className={`block text-[10px] font-semibold uppercase tracking-[0.18em] ${taglineClassName}`}>
                        {tagline}
                    </span>
                )}
            </span>
        </span>
    );
}
