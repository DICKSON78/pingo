import Icon from '@/Components/Icon';
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function FlashMessage() {
    const flash = usePage().props.flash;
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        setVisible(Boolean(flash?.message));
    }, [flash]);

    if (!visible || !flash?.message) {
        return null;
    }

    return (
        <div className={`notice mb-5 ${flash.type === 'error' ? 'error' : 'success'}`}>
            <Icon name={flash.type === 'error' ? 'WarningCircle' : 'Check'} size={18} />
            <span className="flex-1">{flash.message}</span>
            <button
                type="button"
                onClick={() => setVisible(false)}
                className="text-muted hover:text-primary-dark"
                aria-label="Dismiss"
            >
                <Icon name="X" size={16} />
            </button>
        </div>
    );
}
