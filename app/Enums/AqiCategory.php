<?php

namespace App\Enums;

/**
 * US EPA Air Quality Index categories.
 *
 * @see https://www.airnow.gov/aqi/aqi-basics/
 */
enum AqiCategory: string
{
    case Good = 'good';
    case Moderate = 'moderate';
    case UnhealthyForSensitiveGroups = 'unhealthy_sensitive';
    case Unhealthy = 'unhealthy';
    case VeryUnhealthy = 'very_unhealthy';
    case Hazardous = 'hazardous';

    public static function fromUsAqi(?int $aqi): ?self
    {
        return match (true) {
            $aqi === null => null,
            $aqi <= 50 => self::Good,
            $aqi <= 100 => self::Moderate,
            $aqi <= 150 => self::UnhealthyForSensitiveGroups,
            $aqi <= 200 => self::Unhealthy,
            $aqi <= 300 => self::VeryUnhealthy,
            default => self::Hazardous,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Good',
            self::Moderate => 'Moderate',
            self::UnhealthyForSensitiveGroups => 'Unhealthy for Sensitive Groups',
            self::Unhealthy => 'Unhealthy',
            self::VeryUnhealthy => 'Very Unhealthy',
            self::Hazardous => 'Hazardous',
        };
    }

    public function advice(): string
    {
        return match ($this) {
            self::Good => 'Air quality is satisfactory and poses little or no risk.',
            self::Moderate => 'Acceptable air quality. Unusually sensitive people should consider limiting prolonged outdoor exertion.',
            self::UnhealthyForSensitiveGroups => 'Sensitive groups (children, older adults, people with respiratory conditions) should reduce prolonged outdoor exertion.',
            self::Unhealthy => 'Everyone may begin to experience health effects. Limit prolonged outdoor exertion.',
            self::VeryUnhealthy => 'Health alert: the risk of health effects is increased for everyone. Avoid outdoor exertion.',
            self::Hazardous => 'Health warning of emergency conditions. Everyone should remain indoors.',
        };
    }

    /**
     * @return array{key: string, label: string, advice: string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->value,
            'label' => $this->label(),
            'advice' => $this->advice(),
        ];
    }
}
