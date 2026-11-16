export default function SelectInput({ className = '', children, ...props }) {
    return (
        <select
            {...props}
            className={
                'rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-blue-600 focus:ring-blue-600 ' +
                'disabled:bg-slate-100 disabled:text-slate-500 ' +
                className
            }
        >
            {children}
        </select>
    );
}