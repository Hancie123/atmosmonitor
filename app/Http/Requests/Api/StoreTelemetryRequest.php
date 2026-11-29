<?php

namespace App\Http\Requests\Api;

use App\DataTransferObjects\SensorMeasurement;
use App\Http\Middleware\AuthenticateDevice;
use App\Models\Device;
use App\Models\SensorReading;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Accepts either a single reading (metrics at the top level) or a batch:
 *
 *   {"firmware": "1.0.0", "readings": [{"recorded_at": "...", "pm2_5": 12.3, ...}, ...]}
 */
class StoreTelemetryRequest extends FormRequest
{
    public const MAX_BATCH = 100;

    /** Validation bounds per metric: [min, max]. Chosen to reject obvious sensor faults. */
    private const BOUNDS = [
        'pm1_0' => [0, 1000],
        'pm2_5' => [0, 1000],
        'pm10' => [0, 2000],
        'co2' => [0, 10000],
        'tvoc' => [0, 60000],
        'temperature' => [-40, 85],
        'humidity' => [0, 100],
        'pressure' => [300, 1100],
        'rssi' => [-120, 0],
    ];

    public function authorize(): bool
    {
        return $this->device() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('readings')) {
            $this->merge([
                'readings' => [$this->only(['recorded_at', ...SensorReading::METRICS])],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'firmware' => ['nullable', 'string', 'max:40'],
            'readings' => ['required', 'array', 'min:1', 'max:'.self::MAX_BATCH],
            'readings.*' => ['array'],
            'readings.*.recorded_at' => [
                'nullable',
                'date',
                'after_or_equal:'.now()->subDays(7)->toIso8601String(),
                'before_or_equal:'.now()->addMinutes(5)->toIso8601String(),
            ],
        ];

        foreach (self::BOUNDS as $metric => [$min, $max]) {
            $rules["readings.*.{$metric}"] = ['nullable', 'numeric', "between:{$min},{$max}"];
        }

        return $rules;
    }

    /**
     * Each reading must carry at least one metric.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ((array) $this->input('readings', []) as $index => $reading) {
                    $hasMetric = collect(SensorReading::METRICS)
                        ->contains(fn ($metric) => is_array($reading) && isset($reading[$metric]));

                    if (! $hasMetric) {
                        $validator->errors()->add("readings.{$index}", 'A reading must include at least one metric.');
                    }
                }
            },
        ];
    }

    public function device(): ?Device
    {
        return $this->attributes->get(AuthenticateDevice::ATTRIBUTE);
    }

    /**
     * @return list<SensorMeasurement>
     */
    public function measurements(): array
    {
        $now = CarbonImmutable::now('UTC');

        return array_map(
            fn (array $reading) => SensorMeasurement::fromArray($reading, $now),
            array_values($this->validated('readings')),
        );
    }
}
