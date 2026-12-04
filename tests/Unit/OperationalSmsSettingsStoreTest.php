<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\OperationalSmsSettingsStore;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalSmsSettingsStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_update_persists_request_created_settings(): void
    {
        $store = new OperationalSmsSettingsStore;
        $store->update([
            'enabled' => true,
            'request_created' => [
                'send_to_customer' => true,
                'customer_pattern_code' => 'CUST-1',
                'send_to_managers' => true,
                'manager_pattern_code' => 'MGR-1',
                'manager_user_ids' => [3, 1, 3],
            ],
        ]);

        $resolved = $store->resolved();

        $this->assertTrue($resolved['enabled']);
        $this->assertTrue($resolved['request_created']['send_to_customer']);
        $this->assertSame('CUST-1', $resolved['request_created']['customer_pattern_code']);
        $this->assertTrue($resolved['request_created']['send_to_managers']);
        $this->assertSame('MGR-1', $resolved['request_created']['manager_pattern_code']);
        $this->assertSame([3, 1], $resolved['request_created']['manager_user_ids']);
    }
}
