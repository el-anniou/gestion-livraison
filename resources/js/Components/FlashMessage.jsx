import { usePage } from '@inertiajs/react';

export default function FlashMessage() {
    const { flash, errors } = usePage().props;
    const refus = errors?.suppression;

    if (!flash?.success && !flash?.error && !refus) {
        return null;
    }

    return (
        <div className="mb-4 space-y-2">
            {flash?.success && <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">{flash.success}</div>}
            {flash?.error && <div className="rounded-md bg-red-50 p-3 text-sm text-red-800">{flash.error}</div>}
            {refus && <div className="rounded-md bg-red-50 p-3 text-sm text-red-800">{refus}</div>}
        </div>
    );
}