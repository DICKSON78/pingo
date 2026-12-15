import {
    Dialog,
    DialogPanel,
    Transition,
    TransitionChild,
} from '@headlessui/react';
import { ConfirmProvider } from '@/Components/ConfirmDialog';

export default function Modal({
    children,
    show = false,
    maxWidth = '2xl',
    closeable = true,
    onClose = () => {},
}) {
    const close = () => {
        if (closeable) {
            onClose();
        }
    };

    const widths = {
        sm: '420px',
        md: '560px',
        lg: '640px',
        xl: '720px',
        '2xl': '820px',
    };

    return (
        <Transition show={show} leave="duration-200">
            <Dialog as="div" className="modal-backdrop" onClose={close}>
                <TransitionChild
                    enter="ease-out duration-300"
                    enterFrom="opacity-0"
                    enterTo="opacity-100"
                    leave="ease-in duration-200"
                    leaveFrom="opacity-100"
                    leaveTo="opacity-0"
                >
                    <div className="absolute inset-0 bg-slate-950/40" />
                </TransitionChild>

                <TransitionChild
                    enter="ease-out duration-300"
                    enterFrom="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    enterTo="opacity-100 translate-y-0 sm:scale-100"
                    leave="ease-in duration-200"
                    leaveFrom="opacity-100 translate-y-0 sm:scale-100"
                    leaveTo="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <DialogPanel className="modal-card" style={{ maxWidth: widths[maxWidth], padding: 0 }}>
                        {/* Confirmations raised inside a modal must nest within it, so an outside click closes only the confirmation. */}
                        <ConfirmProvider>{children}</ConfirmProvider>
                    </DialogPanel>
                </TransitionChild>
            </Dialog>
        </Transition>
    );
}
