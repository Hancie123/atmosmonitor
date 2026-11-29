import { Head, useForm } from '@inertiajs/react';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event) => {
        event.preventDefault();
        form.post('/admin/login', { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title="Admin sign in" />

            <h1 className="text-xl font-semibold tracking-tight text-slate-900">Admin sign in</h1>
            <p className="mt-1 text-sm text-slate-500">Manage locations, devices and data.</p>

            <form onSubmit={submit} className="mt-6 space-y-4" noValidate>
                <div>
                    <label htmlFor="email" className="block text-sm font-medium text-slate-700">
                        Email
                    </label>
                    <input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-slate-300 focus:ring-2 focus:ring-sky-600 focus:outline-none"
                    />
                    {form.errors.email && <p className="mt-1 text-xs text-red-600">{form.errors.email}</p>}
                </div>

                <div>
                    <label htmlFor="password" className="block text-sm font-medium text-slate-700">
                        Password
                    </label>
                    <input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-slate-300 focus:ring-2 focus:ring-sky-600 focus:outline-none"
                    />
                    {form.errors.password && <p className="mt-1 text-xs text-red-600">{form.errors.password}</p>}
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        checked={form.data.remember}
                        onChange={(e) => form.setData('remember', e.target.checked)}
                        className="size-4 rounded border-slate-300 text-sky-600"
                    />
                    Remember me
                </label>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="w-full rounded-lg bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-500 disabled:opacity-60"
                >
                    {form.processing ? 'Signing in…' : 'Sign in'}
                </button>
            </form>
        </>
    );
}
