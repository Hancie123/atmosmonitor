/** WMO weather interpretation codes → label + icon key. */
const CODES = [
    [[0], 'Clear sky', 'clear'],
    [[1], 'Mainly clear', 'clear'],
    [[2], 'Partly cloudy', 'partly'],
    [[3], 'Overcast', 'cloud'],
    [[45, 48], 'Fog', 'fog'],
    [[51, 53, 55, 56, 57], 'Drizzle', 'rain'],
    [[61, 63, 65, 66, 67, 80, 81, 82], 'Rain', 'rain'],
    [[71, 73, 75, 77, 85, 86], 'Snow', 'snow'],
    [[95, 96, 99], 'Thunderstorm', 'storm'],
];

export function describeWeather(code) {
    const match = CODES.find(([codes]) => codes.includes(code));
    return match ? { label: match[1], icon: match[2] } : { label: '—', icon: 'cloud' };
}
