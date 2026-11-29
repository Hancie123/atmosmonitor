/** On-site sensor metrics (keys match App\Models\SensorReading::METRICS). */
export const SENSOR_METRICS = [
    { key: 'pm2_5', label: 'PM2.5', unit: 'µg/m³', digits: 1 },
    { key: 'pm10', label: 'PM10', unit: 'µg/m³', digits: 1 },
    { key: 'pm1_0', label: 'PM1.0', unit: 'µg/m³', digits: 1 },
    { key: 'co2', label: 'CO₂', unit: 'ppm', digits: 0 },
    { key: 'tvoc', label: 'TVOC', unit: 'ppb', digits: 0 },
    { key: 'temperature', label: 'Temperature', unit: '°C', digits: 1 },
    { key: 'humidity', label: 'Humidity', unit: '%', digits: 0 },
    { key: 'pressure', label: 'Pressure', unit: 'hPa', digits: 0 },
];

export const DEVICE_STATUS = {
    online: { label: 'Online', className: 'bg-emerald-100 text-emerald-800 ring-emerald-600/20', dot: 'bg-emerald-500' },
    offline: { label: 'Offline', className: 'bg-amber-100 text-amber-800 ring-amber-600/20', dot: 'bg-amber-500' },
    never_seen: { label: 'Awaiting data', className: 'bg-slate-100 text-slate-700 ring-slate-500/20', dot: 'bg-slate-400' },
    revoked: { label: 'Revoked', className: 'bg-red-100 text-red-800 ring-red-600/20', dot: 'bg-red-500' },
};
