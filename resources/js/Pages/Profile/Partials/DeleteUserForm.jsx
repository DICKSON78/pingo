import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PasswordInput from '@/Components/PasswordInput';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

/**
 * Deletes the signed-in account. Password accounts confirm with their password;
 * accounts made with "Continue with Google" have none, so they type their email instead.
 */
export default function DeleteUserForm({ className = '', confirmWith = 'password' }) {
    const user = usePage().props.auth.user;
    const withEmail = confirmWith === 'email';
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const confirmationInput = useRef();

    const { data, setData, delete: destroy, processing, reset, errors, clearErrors } = useForm({
        password: '',
        email_confirmation: '',
    });

    const fieldError = withEmail ? errors.email_confirmation : errors.password;

    const deleteUser = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => confirmationInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);
        clearErrors();
        reset();
    };

    return (
        <section className={`space-y-6 ${className}`}>
            <header>
                <h2 className="card-title">Delete Account</h2>

                <p className="mt-1 text-sm text-muted">
                    Deleting your account permanently removes your contacts, groups, campaigns, reports, API tokens and any
                    credits you have left. This cannot be undone.
                </p>
            </header>

            <DangerButton onClick={() => setConfirmingUserDeletion(true)}>Delete Account</DangerButton>

            <Modal show={confirmingUserDeletion} onClose={closeModal}>
                <form onSubmit={deleteUser} className="p-6">
                    <h2 className="card-title">Are you sure you want to delete your account?</h2>

                    <p className="mt-1 text-sm text-muted">
                        Everything in this account is deleted for good
                        {user.credits > 0 ? `, including your ${user.credits.toLocaleString()} unused credits` : ''}.{' '}
                        {withEmail ? (
                            <>
                                You signed in with Google, so type your email address <strong className="text-ink">{user.email}</strong> to confirm.
                            </>
                        ) : (
                            'Enter your password to confirm.'
                        )}
                    </p>

                    <div className="mt-6">
                        {withEmail ? (
                            <>
                                <InputLabel htmlFor="email_confirmation" value="Email address" className="sr-only" />
                                <TextInput
                                    id="email_confirmation"
                                    name="email_confirmation"
                                    type="email"
                                    ref={confirmationInput}
                                    value={data.email_confirmation}
                                    onChange={(e) => setData('email_confirmation', e.target.value)}
                                    className="mt-1 block w-3/4"
                                    autoComplete="off"
                                    isFocused
                                    placeholder={user.email}
                                />
                            </>
                        ) : (
                            <>
                                <InputLabel htmlFor="password" value="Password" className="sr-only" />
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    ref={confirmationInput}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    wrapperClassName="mt-1 w-3/4"
                                    className="block w-full"
                                    autoComplete="current-password"
                                    isFocused
                                    placeholder="Password"
                                />
                            </>
                        )}

                        <InputError message={fieldError} className="mt-2" />
                    </div>

                    <div className="mt-6 flex justify-end">
                        <SecondaryButton onClick={closeModal}>Cancel</SecondaryButton>

                        <DangerButton className="ms-3" disabled={processing}>
                            Delete Account
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </section>
    );
}
