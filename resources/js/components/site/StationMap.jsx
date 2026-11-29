import L from 'leaflet';
import { useEffect, useMemo } from 'react';
import { MapContainer, Marker, TileLayer, Tooltip, useMap } from 'react-leaflet';
import { categoryKeyFromAqi, categoryStyle } from '@/lib/aqi';

function markerIcon(aqi, selected) {
    const size = selected ? 46 : 38;
    const colour = categoryStyle(categoryKeyFromAqi(aqi)).bar;

    return L.divIcon({
        className: '',
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2],
        html: `<div class="aqi-marker${selected ? ' is-selected' : ''}" style="width:${size}px;height:${size}px;background:${colour}">${aqi ?? '–'}</div>`,
    });
}

/** Keeps the map framed on the selected station. */
function FocusOn({ station, stations }) {
    const map = useMap();

    useEffect(() => {
        if (station) {
            map.flyTo([station.latitude, station.longitude], Math.max(map.getZoom(), 5), { duration: 0.8 });
        } else if (stations.length > 1) {
            map.fitBounds(stations.map((s) => [s.latitude, s.longitude]), { padding: [60, 60] });
        }
    }, [station?.id]); // eslint-disable-line react-hooks/exhaustive-deps

    return null;
}

/**
 * @param {{ stations: Array<{id:number,name:string,latitude:number,longitude:number,us_aqi:number|null}>, selectedId?: number, onSelect?: (id:number)=>void, className?: string }} props
 */
export default function StationMap({ stations, selectedId, onSelect, className = 'h-[420px]' }) {
    const selected = stations.find((s) => s.id === selectedId);
    const center = selected ? [selected.latitude, selected.longitude] : [20, 0];
    const icons = useMemo(() => new Map(stations.map((s) => [s.id, markerIcon(s.us_aqi, s.id === selectedId)])), [stations, selectedId]);

    return (
        <MapContainer center={center} zoom={selected ? 5 : 2} scrollWheelZoom={false} worldCopyJump className={`z-0 w-full ${className}`}>
            <TileLayer
                url="https://tile.openstreetmap.org/{z}/{x}/{y}.png"
                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                maxZoom={19}
            />
            <FocusOn station={selected} stations={stations} />
            {stations.map((s) => (
                <Marker
                    key={s.id}
                    position={[s.latitude, s.longitude]}
                    icon={icons.get(s.id)}
                    zIndexOffset={s.id === selectedId ? 1000 : 0}
                    eventHandlers={{ click: () => onSelect?.(s.id) }}
                >
                    <Tooltip direction="top" offset={[0, -20]}>
                        <strong>{s.name}</strong> · AQI {s.us_aqi ?? '—'}
                    </Tooltip>
                </Marker>
            ))}
        </MapContainer>
    );
}
