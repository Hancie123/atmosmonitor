<?php

namespace App\DataTransferObjects;

/**
 * A location resolved by the upstream geocoding service.
 */
final readonly class GeocodedLocation
{
    public function __construct(
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $timezone = 'UTC',
        public ?int $externalId = null,
        public ?string $region = null,
        public ?string $country = null,
        public ?string $countryCode = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            latitude: round((float) $data['latitude'], 6),
            longitude: round((float) $data['longitude'], 6),
            timezone: $data['timezone'] ?? 'UTC',
            externalId: isset($data['external_id']) ? (int) $data['external_id'] : null,
            region: $data['region'] ?? null,
            country: $data['country'] ?? null,
            countryCode: isset($data['country_code']) ? strtoupper($data['country_code']) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'name' => $this->name,
            'region' => $this->region,
            'country' => $this->country,
            'country_code' => $this->countryCode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'timezone' => $this->timezone,
        ];
    }
}
