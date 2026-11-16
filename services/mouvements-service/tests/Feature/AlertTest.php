<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Movement;
use App\Models\MovementAlert;
use App\Models\MovementType;
use App\Services\MovementAlertService;
use Database\Seeders\MovementTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    private const ASSET_UUID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MovementTypeSeeder::class);

        Http::fake([
            '*/api/auth/me' => Http::response([
                'user' => [
                    'id' => 'uuid-admin',
                    'first_name' => 'Admin',
                    'last_name' => 'Test',
                    'email' => 'admin@test.tg',
                    'roles' => [['id' => 'r', 'name' => 'admin', 'label' => 'Admin']],
                    'permissions' => [
                        ['id' => 'p1', 'name' => 'movements.view', 'label' => ''],
                        ['id' => 'p2', 'name' => 'movements.create', 'label' => ''],
                        ['id' => 'p3', 'name' => 'movements.validate', 'label' => ''],
                    ],
                ],
            ], 200),
        ]);
    }

    private function headers(): array
    {
        return ['Authorization' => 'Bearer fake-token', 'Accept' => 'application/json'];
    }

    private function makeValidatedTransfer(int $hoursAgo = 72): Movement
    {
        $movement = Movement::create([
            'asset_uuid' => self::ASSET_UUID,
            'movement_type_id' => MovementType::where('code', 'transfert')->first()->id,
            'destination_service' => 'Service B',
            'motif' => 'Mutation',
            'movement_date' => now()->subHours($hoursAgo),
            'status' => Movement::STATUS_VALIDE,
            'validated_at' => now()->subHours($hoursAgo),
        ]);

        Assignment::create([
            'movement_id' => $movement->id,
            'asset_uuid' => self::ASSET_UUID,
            'to_service' => 'Service B',
            'assigned_at' => now()->subHours($hoursAgo),
        ]);

        return $movement;
    }

    public function test_scan_detects_unconfirmed_transfer(): void
    {
        $this->makeValidatedTransfer(72);

        $result = (new MovementAlertService())->scan();

        $this->assertGreaterThan(0, $result['created']);
        $this->assertTrue(
            MovementAlert::where('type', MovementAlert::TYPE_TRANSFERT_NON_CONFIRME)
                ->where('is_resolved', false)->exists()
        );
    }

    public function test_confirmed_transfer_does_not_alert(): void
    {
        $movement = $this->makeValidatedTransfer(72);
        $movement->assignment->update(['confirmed_at' => now()]);

        (new MovementAlertService())->scan();

        $this->assertFalse(
            MovementAlert::where('type', MovementAlert::TYPE_TRANSFERT_NON_CONFIRME)->exists()
        );
    }

    public function test_alert_api_scan_stats_and_resolve(): void
    {
        $this->makeValidatedTransfer(72);

        $this->postJson('/api/alerts/scan', [], $this->headers())->assertOk();

        $alert = MovementAlert::first();
        $this->assertNotNull($alert);

        $this->getJson('/api/alerts/stats', $this->headers())
            ->assertOk()
            ->assertJsonStructure(['by_type', 'by_severity', 'total_unresolved']);

        $this->postJson("/api/alerts/{$alert->id}/resolve", [], $this->headers())->assertOk();
        $this->assertTrue($alert->fresh()->is_resolved);
    }
}
