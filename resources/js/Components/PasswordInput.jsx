import Icon from '@/Components/Icon';
import TextInput from '@/Components/TextInput';
import { forwardRef, useState } from 'react';

/**
 * A password field with an eye button to show or hide what was typed.
 * Each field keeps its own visibility, so showing one never reveals another.
 */
export default forwardRef(function PasswordInput({ className = '', wrapperClassName = '', leadingIcon = false, ...props }, ref) {
    const [visible, setVisible] = useState(false);

    return (
        <div className={`relative ${wrapperClassName}`}>
            {leadingIcon && (
                <Icon name="Shield" size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted/60" />
            )}
            <TextInput
                {...props}
                ref={ref}
                type={visible ? 'text' : 'password'}
                className={`${className} ${leadingIcon ? '!pl-11' : ''} !pr-11`}
                autoCapitalize="none"
                autoCorrect="off"
                spellCheck={false}
            />
            <button
                type="button"
                onClick={() => setVisible((current) => !current)}
                className="absolute inset-y-0 right-0 flex items-center pr-3.5 text-muted/60 transition hover:text-primary focus-visible:text-primary"
                aria-label={visible ? 'Hide password' : 'Show password'}
                aria-pressed={visible}
                aria-controls={props.id}
            >
                <Icon name={visible ? 'EyeSlash' : 'Eye'} size={17} />
            </button>
        </div>
    );
});
