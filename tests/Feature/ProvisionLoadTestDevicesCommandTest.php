<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProvisionLoadTestDevicesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_provisions_devices_and_exports_working_tokens(): void
    {
        $output = storage_path('framework/testing/loadtest-devices.json');
        File::delete($output);

        $this->artisan('atmos:loadtest:devices', ['count' => 3, '--output' => $output])->assertSuccessful();

        $exported = json_decode(File::get($output), true);

        $this->assertCount(3, $exported);
        $this->assertSame(3, Device::where('model', 'k6-sim')->count());
        $this->assertSame($exported[0]['uuid'], app(DeviceService::class)->authenticate($exported[0]['token'])?->uuid);

        File::delete($output);
    }

    public function test_it_rejects_invalid_counts(): void
    {
        $this->artisan('atmos:loadtest:devices', ['count' => 0])->assertFailed();

        $this->assertSame(0, Device::count());
    }
}
