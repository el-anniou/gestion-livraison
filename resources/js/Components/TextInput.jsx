import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

export default forwardRef(function TextInput({ type = 'text', className = '', isFocused = false, ...props }, ref) {
    const local = useRef(null);

    useImperativeHandle(ref, () => ({
        focus: () => local.current?.focus(),
    }));

    useEffect(() => {
        if (isFocused) {
            local.current?.focus();
        }
    }, [isFocused]);

    return (
        <input
            {...props}
            type={type}
            ref={local}
            className={
                'rounded-lg border-slate-300 text-slate-900 shadow-sm placeholder:text-slate-400 ' +
                'focus:border-blue-600 focus:ring-blue-600 disabled:bg-slate-100 disabled:text-slate-500 ' +
                className
            }
        />
    );
});