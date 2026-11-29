/**
 * Original line icons for the public website (24×24, currentColor).
 */
const base = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinecap: 'round', strokeLinejoin: 'round', viewBox: '0 0 24 24' };

export function Icon({ name, className = 'size-6' }) {
    const Cmp = ICONS[name] ?? ICONS.dot;
    return <Cmp className={className} />;
}

/* Particle cloud with a label inside, for pollutant cards. */
function Particles({ label, className }) {
    return (
        <svg {...base} viewBox="0 0 40 32" className={className} aria-hidden="true">
            <path d="M10 26h20a7 7 0 0 0 .8-13.95A9.5 9.5 0 0 0 12.6 9.2 7.5 7.5 0 0 0 10 26Z" />
            {[[13, 22], [17, 19], [22, 22], [26, 18], [29, 22], [15, 15], [20, 14]].map(([cx, cy]) => (
                <circle key={`${cx}-${cy}`} cx={cx} cy={cy} r="0.9" fill="currentColor" stroke="none" />
            ))}
            {label && (
                <text x="20" y="31.5" textAnchor="middle" fontSize="6.5" fontWeight="700" fill="currentColor" stroke="none">
                    {label}
                </text>
            )}
        </svg>
    );
}

function Molecule({ label, className }) {
    return (
        <svg {...base} viewBox="0 0 40 32" className={className} aria-hidden="true">
            <circle cx="14" cy="14" r="6" />
            <circle cx="27" cy="10" r="4" />
            <circle cx="27" cy="21" r="4" />
            <path d="M19.5 12.5 23.2 11M19.3 16.5l4.1 2.8" />
            {label && (
                <text x="20" y="31.5" textAnchor="middle" fontSize="6.5" fontWeight="700" fill="currentColor" stroke="none">
                    {label}
                </text>
            )}
        </svg>
    );
}

const ICONS = {
    dot: (p) => (
        <svg {...base} {...p}>
            <circle cx="12" cy="12" r="3" />
        </svg>
    ),
    pm2_5: (p) => <Particles label="PM2.5" {...p} />,
    pm10: (p) => <Particles label="PM10" {...p} />,
    ozone: (p) => <Molecule label="O₃" {...p} />,
    nitrogen_dioxide: (p) => <Molecule label="NO₂" {...p} />,
    sulphur_dioxide: (p) => <Molecule label="SO₂" {...p} />,
    carbon_monoxide: (p) => <Molecule label="CO" {...p} />,

    search: (p) => (
        <svg {...base} {...p}>
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </svg>
    ),
    pin: (p) => (
        <svg {...base} {...p}>
            <path d="M12 21s-7-6.1-7-11.5a7 7 0 1 1 14 0C19 14.9 12 21 12 21Z" />
            <circle cx="12" cy="9.5" r="2.5" />
        </svg>
    ),
    heart: (p) => (
        <svg {...base} {...p}>
            <path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z" />
        </svg>
    ),
    heartFilled: (p) => (
        <svg {...base} fill="currentColor" {...p}>
            <path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z" />
        </svg>
    ),
    arrow: (p) => (
        <svg {...base} {...p}>
            <path d="M7 17 17 7M9 7h8v8" />
        </svg>
    ),
    chevron: (p) => (
        <svg {...base} {...p}>
            <path d="m9 6 6 6-6 6" />
        </svg>
    ),
    lineChart: (p) => (
        <svg {...base} {...p}>
            <path d="M4 19h16M5 15l4-5 4 3 6-7" />
        </svg>
    ),
    barChart: (p) => (
        <svg {...base} {...p}>
            <path d="M4 20h16M7 17V9M12 17V5M17 17v-6" />
        </svg>
    ),
    clock: (p) => (
        <svg {...base} {...p}>
            <circle cx="12" cy="12" r="8" />
            <path d="M12 8v4l2.5 2" />
        </svg>
    ),

    /* Weather */
    clear: (p) => (
        <svg {...base} {...p}>
            <circle cx="12" cy="12" r="4.2" fill="#fbbf24" stroke="#f59e0b" />
            <path stroke="#f59e0b" d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4" />
        </svg>
    ),
    partly: (p) => (
        <svg {...base} {...p}>
            <circle cx="9" cy="9" r="3.4" fill="#fbbf24" stroke="#f59e0b" />
            <path stroke="#f59e0b" d="M9 2.8v1.4M2.8 9h1.4M4.6 4.6l1 1M13.4 4.6l-1 1" />
            <path fill="#e2e8f0" stroke="#94a3b8" d="M8 20h9a3.5 3.5 0 0 0 .4-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 8 20Z" />
        </svg>
    ),
    cloud: (p) => (
        <svg {...base} {...p}>
            <path fill="#e2e8f0" stroke="#94a3b8" d="M7 19h10.5a4 4 0 0 0 .5-8 6 6 0 0 0-11.4 1.6A3.3 3.3 0 0 0 7 19Z" />
        </svg>
    ),
    fog: (p) => (
        <svg {...base} {...p} stroke="#94a3b8">
            <path d="M4 9h16M6 13h12M4 17h16" />
        </svg>
    ),
    rain: (p) => (
        <svg {...base} {...p}>
            <path fill="#e2e8f0" stroke="#94a3b8" d="M7 15h10.5a4 4 0 0 0 .5-8 6 6 0 0 0-11.4 1.6A3.3 3.3 0 0 0 7 15Z" />
            <path stroke="#3b82f6" d="m9 18-1 2.5M13 18l-1 2.5M17 18l-1 2.5" />
        </svg>
    ),
    snow: (p) => (
        <svg {...base} {...p}>
            <path fill="#e2e8f0" stroke="#94a3b8" d="M7 15h10.5a4 4 0 0 0 .5-8 6 6 0 0 0-11.4 1.6A3.3 3.3 0 0 0 7 15Z" />
            <path stroke="#60a5fa" d="M9 19h.01M13 20h.01M17 19h.01" strokeWidth="2.5" />
        </svg>
    ),
    storm: (p) => (
        <svg {...base} {...p}>
            <path fill="#cbd5e1" stroke="#64748b" d="M7 14h10.5a4 4 0 0 0 .5-8 6 6 0 0 0-11.4 1.6A3.3 3.3 0 0 0 7 14Z" />
            <path stroke="#f59e0b" fill="#fbbf24" d="m12 14-2 4h3l-1.5 4" />
        </svg>
    ),
    humidity: (p) => (
        <svg {...base} {...p}>
            <path d="M12 3.5s-6 6.6-6 10.5a6 6 0 0 0 12 0c0-3.9-6-10.5-6-10.5Z" />
            <path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5" />
        </svg>
    ),
    wind: (p) => (
        <svg {...base} {...p}>
            <path d="M3 9h11a3 3 0 1 0-3-3M3 13h15a3 3 0 1 1-3 3M3 17h6" />
        </svg>
    ),
    uv: (p) => (
        <svg {...base} {...p}>
            <circle cx="12" cy="12" r="3.5" />
            <path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4" />
        </svg>
    ),
    thermometer: (p) => (
        <svg {...base} {...p}>
            <path d="M14 14.8V5a2 2 0 1 0-4 0v9.8a4 4 0 1 0 4 0Z" />
        </svg>
    ),

    /* Health recommendations */
    mask: (p) => (
        <svg {...base} {...p}>
            <path d="M5 9c2.5-1.5 11.5-1.5 14 0v4.5c0 2.5-3.5 4.5-7 4.5s-7-2-7-4.5V9Z" />
            <path d="M5 10H3.5a1.5 1.5 0 0 0 0 3H5M19 10h1.5a1.5 1.5 0 0 1 0 3H19M8.5 12h7M9 14.5h6" />
        </svg>
    ),
    window: (p) => (
        <svg {...base} {...p}>
            <rect x="4" y="3.5" width="16" height="17" rx="1.5" />
            <path d="M12 3.5v17M4 12h16" />
        </svg>
    ),
    purifier: (p) => (
        <svg {...base} {...p}>
            <rect x="6.5" y="3" width="11" height="18" rx="3" />
            <path d="M9.5 7h5M9.5 10h5M9.5 13h5" />
            <circle cx="12" cy="17.2" r="1.2" />
        </svg>
    ),
    running: (p) => (
        <svg {...base} {...p}>
            <circle cx="14.5" cy="4.5" r="1.8" />
            <path d="m8 21 3-6 3 2v4M6 12l3-3.5h4.5l2.5 3.5H19M11 15l1.5-6.5" />
        </svg>
    ),
    family: (p) => (
        <svg {...base} {...p}>
            <circle cx="8" cy="6" r="2.2" />
            <circle cx="16.5" cy="9" r="1.8" />
            <path d="M4.5 20v-6a3.5 3.5 0 0 1 7 0v6M13.5 20v-4.2a3 3 0 0 1 6 0V20" />
        </svg>
    ),

    /* Device */
    chip: (p) => (
        <svg {...base} {...p}>
            <rect x="6" y="6" width="12" height="12" rx="1.5" />
            <rect x="9.5" y="9.5" width="5" height="5" rx="0.5" />
            <path d="M9 3v3M12 3v3M15 3v3M9 18v3M12 18v3M15 18v3M3 9h3M3 12h3M3 15h3M18 9h3M18 12h3M18 15h3" />
        </svg>
    ),
};

/**
 * Expressive face for each AQI category (original illustration, scales with category severity).
 */
export function AqiFace({ category = 'good', className = 'size-14' }) {
    const palette = {
        good: ['#d1fae5', '#059669'],
        moderate: ['#fef3c7', '#b45309'],
        unhealthy_sensitive: ['#ffedd5', '#c2410c'],
        unhealthy: ['#fee2e2', '#b91c1c'],
        very_unhealthy: ['#f3e8ff', '#7e22ce'],
        hazardous: ['#ffe4e6', '#881337'],
    }[category] ?? ['#f1f5f9', '#475569'];

    const [fill, ink] = palette;
    const mouth = {
        good: 'M16 27c2.5 3 9.5 3 12 0',
        moderate: 'M17 28h10',
        unhealthy_sensitive: 'M17 29c2.5-2 7.5-2 10 0',
        unhealthy: 'M16 30c3-3.5 9-3.5 12 0',
        very_unhealthy: 'M16 30c3-3.5 9-3.5 12 0',
        hazardous: 'M16 30c3-3.5 9-3.5 12 0',
    }[category];
    const masked = ['unhealthy', 'very_unhealthy', 'hazardous'].includes(category);

    return (
        <svg viewBox="0 0 44 44" className={className} aria-hidden="true">
            <circle cx="22" cy="22" r="20" fill={fill} stroke={ink} strokeWidth="1.5" />
            {category === 'hazardous' ? (
                <path d="m13 15 5 4m0-4-5 4m13-4 5 4m0-4-5 4" stroke={ink} strokeWidth="1.8" strokeLinecap="round" />
            ) : (
                <>
                    <circle cx="15.5" cy="18" r="1.8" fill={ink} />
                    <circle cx="28.5" cy="18" r="1.8" fill={ink} />
                </>
            )}
            {['unhealthy_sensitive', 'unhealthy', 'very_unhealthy'].includes(category) && (
                <path d="M12 13.5 17 12.5M32 13.5 27 12.5" stroke={ink} strokeWidth="1.5" strokeLinecap="round" />
            )}
            {masked ? (
                <g>
                    <path d="M11 24c3-1.5 19-1.5 22 0v4.5c0 3-5 5.5-11 5.5s-11-2.5-11-5.5V24Z" fill="#fff" stroke={ink} strokeWidth="1.4" />
                    <path d="M15 27.5h14M16 30.5h12" stroke={ink} strokeWidth="1" opacity="0.5" />
                </g>
            ) : (
                <path d={mouth} fill="none" stroke={ink} strokeWidth="1.8" strokeLinecap="round" />
            )}
        </svg>
    );
}
