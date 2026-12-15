const paths = {
    ArrowsClockwise: (
        <>
            <path d="M20 11a8 8 0 0 0-14.5-4.5L3 9" />
            <path d="M3 4v5h5" />
            <path d="M4 13a8 8 0 0 0 14.5 4.5L21 15" />
            <path d="M21 20v-5h-5" />
        </>
    ),
    SquaresFour: (
        <>
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        </>
    ),
    UsersThree: (
        <>
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20a6 6 0 0 1 12 0" />
            <path d="M16 5.5a3 3 0 0 1 0 5.5M17 14a6 6 0 0 1 4 6" />
        </>
    ),
    AddressBook: (
        <>
            <rect x="4" y="3" width="16" height="18" rx="3" />
            <circle cx="10" cy="9" r="2.5" />
            <path d="M6.5 16a3.5 3.5 0 0 1 7 0M16 8h2M16 12h2" />
        </>
    ),
    ChatCircleDots: (
        <>
            <path d="M20 11.5a8 8 0 0 1-8 8 9 9 0 0 1-3.3-.6L4 20l1.2-4.2A8 8 0 1 1 20 11.5Z" />
            <circle cx="8.5" cy="11.5" r="1" fill="currentColor" stroke="none" />
            <circle cx="12" cy="11.5" r="1" fill="currentColor" stroke="none" />
            <circle cx="15.5" cy="11.5" r="1" fill="currentColor" stroke="none" />
        </>
    ),
    PaperPlaneTilt: <path d="M21 3 3 10l7 3 3 7 8-17ZM10 13l11-10" />,
    Phone: <path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.2 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.2 2.5.6 3.6a1 1 0 0 1-.2 1l-2.3 2.2Z" />,
    Shield: <path d="M12 3 4 6v6c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V6l-8-3Z" />,
    Code: <path d="m8 8-4 4 4 4m8-8 4 4-4 4M14 4l-4 16" />,
    Globe: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z" />
        </>
    ),
    Tag: (
        <>
            <path d="M20 13 13 20a2 2 0 0 1-2.8 0L3 12.8V4a1 1 0 0 1 1-1h8.8L20 10.2a2 2 0 0 1 0 2.8Z" />
            <circle cx="7.5" cy="7.5" r="1.5" />
        </>
    ),
    Receipt: (
        <>
            <path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Z" />
            <path d="M9 8h6M9 12h6" />
        </>
    ),
    ListChecks: (
        <>
            <path d="M9 6h12M9 12h12M9 18h12" />
            <path d="m3 6 1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17" />
        </>
    ),
    FileText: (
        <>
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" />
            <path d="M14 3v5h5M9 13h6M9 17h6" />
        </>
    ),
    Wallet: (
        <>
            <rect x="3" y="6" width="18" height="14" rx="3" />
            <path d="M3 10h18M16 15h2" />
        </>
    ),
    GearSix: (
        <>
            <circle cx="12" cy="12" r="3" />
            <path d="M12 2.5v3M12 18.5v3M4.3 4.3l2.1 2.1M17.6 17.6l2.1 2.1M2.5 12h3M18.5 12h3M4.3 19.7l2.1-2.1M17.6 6.4l2.1-2.1" />
        </>
    ),
    Bell: (
        <>
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8" />
            <path d="M10 20a2 2 0 0 0 4 0" />
        </>
    ),
    CaretDown: <path d="m6 9 6 6 6-6" />,
    CaretRight: <path d="m9 6 6 6-6 6" />,
    CaretLeft: <path d="m15 6-6 6 6 6" />,
    X: <path d="M6 6l12 12M18 6 6 18" />,
    List: <path d="M4 6h16M4 12h16M4 18h16" />,
    SignOut: <path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M14 8l4 4-4 4M18 12H9" />,
    Lightning: <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" />,
    CalendarBlank: (
        <>
            <rect x="3" y="5" width="18" height="16" rx="3" />
            <path d="M3 10h18M8 3v4M16 3v4" />
        </>
    ),
    Clock: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </>
    ),
    Envelope: (
        <>
            <rect x="3" y="5" width="18" height="14" rx="3" />
            <path d="m3 7 9 6 9-6" />
        </>
    ),
    Plus: <path d="M12 5v14M5 12h14" />,
    MagnifyingGlass: (
        <>
            <circle cx="11" cy="11" r="7" />
            <path d="m16 16 4 4" />
        </>
    ),
    Tray: (
        <>
            <path d="M3 13h5l2 3h4l2-3h5" />
            <path d="M5 5h14l2 8v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5l2-8Z" />
        </>
    ),
    Check: <path d="m5 13 4 4L19 7" />,
    WarningCircle: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5M12 16.5h.01" />
        </>
    ),
    Info: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 7.5h.01" />
        </>
    ),
    Eye: (
        <>
            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z" />
            <circle cx="12" cy="12" r="2.5" />
        </>
    ),
    EyeSlash: (
        <>
            <path d="M3 3l18 18M10.6 6.2A10 10 0 0 1 12 6c6.5 0 10 6 10 6a17 17 0 0 1-3.2 3.7M6.2 6.2A17 17 0 0 0 2 12s3.5 6 10 6a10 10 0 0 0 4-.8" />
        </>
    ),
    CircleNotch: <path d="M12 3a9 9 0 1 0 9 9" />,
    ArrowLeft: <path d="M19 12H5m0 0 6-6m-6 6 6 6" />,
    ArrowRight: <path d="M5 12h14m0 0-6-6m6 6-6 6" />,
    Sparkle: <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z" />,
    ChatCenteredDots: (
        <>
            <path d="M20 12a8 8 0 0 1-8 8H8l-4 2v-5a8 8 0 1 1 16-5Z" />
            <circle cx="9" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="12" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="15" cy="12" r="1" fill="currentColor" stroke="none" />
        </>
    ),
};

export default function Icon({ name, size = 20, className = '', ...props }) {
    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={`shrink-0 ${className}`}
            aria-hidden="true"
            {...props}
        >
            {paths[name] ?? paths.Sparkle}
        </svg>
    );
}
