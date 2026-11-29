export default function Logo({ name = 'AtmosMonitor', inverted = false }) {
    return (
        <span className="flex items-center gap-2.5">
            <span className="flex size-8 items-center justify-center rounded-lg bg-sky-600 text-white">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" className="size-5" aria-hidden="true">
                    <path d="M3 8h11a3 3 0 1 0-3-3M3 12h15a3 3 0 1 1-3 3M3 16h7" strokeLinecap="round" />
                </svg>
            </span>
            <span className={`text-lg font-semibold tracking-tight ${inverted ? 'text-white' : 'text-slate-900'}`}>{name}</span>
        </span>
    );
}
