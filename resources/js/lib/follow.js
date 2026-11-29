import { useCallback, useEffect, useState } from 'react';

const KEY = 'atmos:followed-stations';

function read() {
    try {
        return JSON.parse(localStorage.getItem(KEY) ?? '[]');
    } catch {
        return [];
    }
}

/**
 * Stations the visitor follows, stored in localStorage (no account required).
 */
export function useFollowed() {
    const [ids, setIds] = useState([]);

    useEffect(() => {
        setIds(read());
        const sync = (e) => e.key === KEY && setIds(read());
        window.addEventListener('storage', sync);
        return () => window.removeEventListener('storage', sync);
    }, []);

    const toggle = useCallback((id) => {
        setIds((current) => {
            const next = current.includes(id) ? current.filter((x) => x !== id) : [...current, id];
            localStorage.setItem(KEY, JSON.stringify(next));
            return next;
        });
    }, []);

    return { ids, isFollowed: (id) => ids.includes(id), toggle };
}
