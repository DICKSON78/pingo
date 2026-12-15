import DangerButton from '@/Components/DangerButton';
import Icon from '@/Components/Icon';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { createContext, useCallback, useContext, useRef, useState } from 'react';

const ConfirmContext = createContext(null);

/**
 * Hosts one confirmation dialog for the whole app, replacing window.confirm().
 * Clicking outside the dialog or pressing Escape counts as "Cancel".
 */
export function ConfirmProvider({ children }) {
    const [dialog, setDialog] = useState(null);
    const [open, setOpen] = useState(false);
    const resolver = useRef(null);

    const confirm = useCallback((options) => {
        resolver.current?.(false);

        return new Promise((resolve) => {
            resolver.current = resolve;
            setDialog({
                title: 'Are you sure?',
                confirmLabel: 'Confirm',
                cancelLabel: 'Cancel',
                tone: 'danger',
                ...(typeof options === 'string' ? { message: options } : options),
            });
            setOpen(true);
        });
    }, []);

    const settle = (answer) => {
        resolver.current?.(answer);
        resolver.current = null;
        setOpen(false);
    };

    const ConfirmButton = dialog?.tone === 'danger' ? DangerButton : PrimaryButton;

    return (
        <ConfirmContext.Provider value={confirm}>
            {children}

            <Modal show={open} onClose={() => settle(false)} maxWidth="sm">
                {dialog && (
                    <div className="p-6" role="alertdialog" aria-label={dialog.title}>
                        <div className="flex items-start gap-3">
                            <span className={`icon-tile ${dialog.tone === 'danger' ? 'danger' : ''}`}>
                                <Icon name={dialog.tone === 'danger' ? 'WarningCircle' : 'Info'} size={18} />
                            </span>
                            <div className="min-w-0">
                                <h3 className="card-title">{dialog.title}</h3>
                                {dialog.message && <p className="mt-1 text-sm text-muted">{dialog.message}</p>}
                            </div>
                        </div>
                        <div className="form-actions -mx-6 -mb-6 mt-6">
                            <SecondaryButton onClick={() => settle(false)} autoFocus={dialog.tone === 'danger'}>{dialog.cancelLabel}</SecondaryButton>
                            <ConfirmButton type="button" onClick={() => settle(true)} autoFocus={dialog.tone !== 'danger'}>
                                {dialog.confirmLabel}
                            </ConfirmButton>
                        </div>
                    </div>
                )}
            </Modal>
        </ConfirmContext.Provider>
    );
}

/**
 * Returns confirm(options) which resolves to true when the user confirms.
 *
 * @returns {(options: string | {title?: string, message?: string, confirmLabel?: string, cancelLabel?: string, tone?: 'danger' | 'primary'}) => Promise<boolean>}
 */
export function useConfirm() {
    const confirm = useContext(ConfirmContext);

    if (!confirm) {
        throw new Error('useConfirm must be used inside <ConfirmProvider>.');
    }

    return confirm;
}
