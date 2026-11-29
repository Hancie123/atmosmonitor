/**
 * US EPA AQI breakpoints per pollutant, in the pollutant's regulatory unit,
 * plus helpers to convert Open-Meteo concentrations (µg/m³) and classify them.
 */

const CATEGORY_KEYS = ['good', 'moderate', 'unhealthy_sensitive', 'unhealthy', 'very_unhealthy', 'hazardous'];

// Upper bound of each category, in the listed unit.
export const BREAKPOINTS = {
    aqi: { label: 'AQI (US)', unit: '', bounds: [50, 100, 150, 200, 300, 500] },
    pm2_5: { label: 'PM2.5', unit: 'µg/m³', bounds: [9.0, 35.4, 55.4, 125.4, 225.4, 325.4] },
    pm10: { label: 'PM10', unit: 'µg/m³', bounds: [54, 154, 254, 354, 424, 604] },
    ozone: { label: 'O₃', unit: 'ppb (8-h)', bounds: [54, 70, 85, 105, 200, 604] },
    carbon_monoxide: { label: 'CO', unit: 'ppm (8-h)', bounds: [4.4, 9.4, 12.4, 15.4, 30.4, 50.4] },
    sulphur_dioxide: { label: 'SO₂', unit: 'ppb (1-h)', bounds: [35, 75, 185, 304, 604, 1004] },
    nitrogen_dioxide: { label: 'NO₂', unit: 'ppb (1-h)', bounds: [53, 100, 360, 649, 1249, 2049] },
};

// Molecular weights for µg/m³ → ppb (at 25 °C, 1 atm: ppb = µg/m³ × 24.45 / MW).
const MW = { ozone: 48.0, nitrogen_dioxide: 46.01, sulphur_dioxide: 64.07, carbon_monoxide: 28.01 };

/** Convert an Open-Meteo µg/m³ value to the unit used by BREAKPOINTS. */
export function toRegulatoryUnit(key, ugm3) {
    if (ugm3 === null || ugm3 === undefined) return null;
    if (!MW[key]) return ugm3;
    const ppb = (ugm3 * 24.45) / MW[key];
    return key === 'carbon_monoxide' ? ppb / 1000 : ppb;
}

/** Category key for a pollutant concentration (µg/m³) or an AQI value (key 'aqi'). */
export function pollutantCategory(key, value) {
    const v = key === 'aqi' ? value : toRegulatoryUnit(key, value);
    if (v === null || v === undefined) return null;
    const idx = BREAKPOINTS[key].bounds.findIndex((upper) => v <= upper);
    return CATEGORY_KEYS[idx === -1 ? CATEGORY_KEYS.length - 1 : idx];
}

/** Human-readable range strings per category for a breakpoint table. */
export function categoryRanges(key) {
    const { bounds } = BREAKPOINTS[key];
    const step = key === 'pm2_5' || key === 'carbon_monoxide' ? 0.1 : 1;
    const fmt = (n) => (step < 1 ? n.toFixed(1) : String(Math.round(n)));

    return bounds.map((upper, i) => {
        const lower = i === 0 ? 0 : bounds[i - 1] + step;
        return i === bounds.length - 1 ? `${fmt(lower)}+` : `${fmt(lower)} – ${fmt(upper)}`;
    });
}

/** WHO 2021 24-hour PM2.5 guideline (µg/m³). */
export const WHO_PM25_24H = 15;
