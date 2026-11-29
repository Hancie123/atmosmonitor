<?php

namespace Tests\Unit;

use App\Enums\AqiCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AqiCategoryTest extends TestCase
{
    public static function breakpoints(): array
    {
        return [
            [0, AqiCategory::Good],
            [50, AqiCategory::Good],
            [51, AqiCategory::Moderate],
            [100, AqiCategory::Moderate],
            [101, AqiCategory::UnhealthyForSensitiveGroups],
            [150, AqiCategory::UnhealthyForSensitiveGroups],
            [151, AqiCategory::Unhealthy],
            [200, AqiCategory::Unhealthy],
            [201, AqiCategory::VeryUnhealthy],
            [300, AqiCategory::VeryUnhealthy],
            [301, AqiCategory::Hazardous],
            [500, AqiCategory::Hazardous],
        ];
    }

    #[DataProvider('breakpoints')]
    public function test_it_maps_us_aqi_to_epa_category(int $aqi, AqiCategory $expected): void
    {
        $this->assertSame($expected, AqiCategory::fromUsAqi($aqi));
    }

    public function test_it_returns_null_for_missing_values(): void
    {
        $this->assertNull(AqiCategory::fromUsAqi(null));
    }

    public function test_every_category_has_label_and_advice(): void
    {
        foreach (AqiCategory::cases() as $category) {
            $this->assertNotEmpty($category->label());
            $this->assertNotEmpty($category->advice());
        }
    }
}
