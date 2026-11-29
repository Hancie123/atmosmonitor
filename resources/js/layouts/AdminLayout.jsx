import { Link, router, usePage } from '@inertiajs/react';
import FlashMessages from '@/components/FlashMessages';
import Logo from '@/components/Logo';

const NAV = [
    { href: '/admin', label: 'Overview', match: (url) => url === '/admin' },
    { href: '/admin/locations', label: 'Locations', match: (url) => url.startsWith('/admin/locations') },
    { href: '/admin/devices', label: 'Devices', match: (url) => url.startsWith('/admin/devices') },
];

export default function AdminLayout({ children }) {
    const { app, auth } = usePage().props;
    const { url } = usePage();
    const path = url.split('?')[0];

    return (
        <div className="flex min-h-screen bg-slate-50">
            <aside className="hidden w-60 shrink-0 flex-col bg-slate-900 md:flex">
                <div className="flex h-16 items-center px-5">
                    <Link href="/admin">
                        <Logo name={app.name} inverted />
                    </Link>
                </div>
                <nav className="flex-1 space-y-1 px-3 py-4">
                    {NAV.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`block rounded-lg px-3 py-2 text-sm font-medium ${
                                item.match(path) ? 'bg-slate-800 text-white' : 'text-slate-400 hover:bg-slate-800/60 hover:text-white'
                            }`}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>
                <div className="border-t border-slate-800 p-4">
                    <a href="/" target="_blank" rel="noreferrer" className="text-xs text-slate-400 hover:text-white">
                        View public website ↗
                    </a>
                </div>
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                    <nav className="flex gap-4 text-sm font-medium md:hidden">
                        {NAV.map((item) => (
                            <Link key={item.href} href={item.href} className={item.match(path) ? 'text-sky-700' : 'text-slate-600'}>
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="hidden md:block">
                        {app.environment !== 'production' && (
                            <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 uppercase">{app.environment}</span>
                        )}
                    </div>
                    <div className="flex items-center gap-4 text-sm">
                        <span className="hidden text-slate-600 sm:inline">{auth.user?.name}</span>
                        <button type="button" onClick={() => router.post('/admin/logout')} className="font-medium text-slate-700 hover:text-slate-900">
                            Sign out
                        </button>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
                    <FlashMessages />
                    {children}
                </main>
            </div>
        </div>
    );
}
