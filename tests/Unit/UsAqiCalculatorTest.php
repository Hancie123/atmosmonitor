<?php

namespace Tests\Unit;

use App\Services\Aqi\UsAqiCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UsAqiCalculatorTest extends TestCase
{
    public static function pm25Cases(): array
    {
        return [
            'zero' => [0.0, 0],
            'top of good' => [9.0, 50],
            'bottom of moderate' => [9.1, 51],
            'top of moderate' => [35.4, 100],
            'truncation (35.49 -> 35.4)' => [35.49, 100],
            'usg' => [55.4, 150],
            'unhealthy' => [125.4, 200],
            'very unhealthy' => [225.4, 300],
            'hazardous top' => [325.4, 500],
            'beyond scale' => [900.0, 500],
        ];
    }

    #[DataProvider('pm25Cases')]
    public function test_pm25_breakpoints(float $concentration, int $expected): void
    {
        $this->assertSame($expected, (new UsAqiCalculator)->forPm25($concentration));
    }

    public static function pm10Cases(): array
    {
        return [
            [0.0, 0],
            [54.0, 50],
            [54.9, 50],
            [55.0, 51],
            [154.0, 100],
            [254.0, 150],
            [604.0, 500],
        ];
    }

    #[DataProvider('pm10Cases')]
    public function test_pm10_breakpoints(float $concentration, int $expected): void
    {
        $this->assertSame($expected, (new UsAqiCalculator)->forPm10($concentration));
    }

    public function test_overall_is_the_maximum_sub_index(): void
    {
        $calculator = new UsAqiCalculator;

        $this->assertSame(100, $calculator->overall(35.4, 20));
        $this->assertSame(150, $calculator->overall(5.0, 254));
        $this->assertSame(50, $calculator->overall(null, 54));
        $this->assertNull($calculator->overall(null, null));
        $this->assertNull($calculator->forPm25(-1));
    }
}
