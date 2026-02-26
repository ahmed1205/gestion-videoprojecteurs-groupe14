<?php

namespace Tests\Feature;

use App\Models\Projector;
use App\Services\ProjectorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectorDetailsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test que l'endpoint show retourne les informations détaillées
     */
    public function test_show_endpoint_returns_detailed_information(): void
    {
        // Créer un projecteur de test
        $projector = Projector::factory()->create([
            'name' => 'Projecteur Test',
            'ip_address' => '192.168.1.100',
            'port' => 4352,
            'location' => 'Salle A101',
            'manufacturer' => 'Epson',
            'model' => 'EB-2250U',
            'is_active' => true,
        ]);

        // Mock du service
        $this->mock(ProjectorService::class, function ($mock) {
            $mock->shouldReceive('getInfo')
                ->once()
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'manufacturer_name' => 'EPSON',
                        'product_name' => 'EB-2250U',
                        'class' => '1',
                    ],
                ]);

            $mock->shouldReceive('getStatus')
                ->once()
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'power' => '1',
                        'input' => '31',
                    ],
                ]);

            $mock->shouldReceive('getLampStatus')
                ->once()
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'lamp1_hours' => 1250,
                    ],
                ]);

            $mock->shouldReceive('getErrorStatus')
                ->once()
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'fan' => '0',
                        'lamp' => '0',
                        'temperature' => '0',
                        'cover' => '0',
                        'filter' => '0',
                        'other' => '0',
                    ],
                ]);
        });

        // Appeler l'endpoint
        $response = $this->getJson("/api/projectors/{$projector->id}");

        // Vérifications
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'ip_address',
                    'port',
                    'location',
                    'manufacturer',
                    'model',
                    'is_active',
                    'created_at',
                    'updated_at',
                    'live_status',
                    'live_info',
                    'lamp_status',
                    'error_status',
                    'is_online',
                    'last_check',
                ],
            ]);

        $data = $response->json('data');
        
        // Vérifier les données de base
        $this->assertEquals('Projecteur Test', $data['name']);
        $this->assertEquals('192.168.1.100', $data['ip_address']);
        $this->assertEquals(4352, $data['port']);
        $this->assertEquals('Salle A101', $data['location']);
        
        // Vérifier les données en temps réel
        $this->assertTrue($data['is_online']);
        $this->assertNotNull($data['live_status']);
        $this->assertEquals('1', $data['live_status']['power']);
        $this->assertNotNull($data['lamp_status']);
        $this->assertEquals(1250, $data['lamp_status']['lamp1_hours']);
    }

    /**
     * Test que l'endpoint gère correctement un projecteur hors ligne
     */
    public function test_show_endpoint_handles_offline_projector(): void
    {
        $projector = Projector::factory()->create([
            'name' => 'Projecteur Offline',
            'ip_address' => '192.168.1.200',
        ]);

        // Mock du service pour simuler un projecteur hors ligne
        $this->mock(ProjectorService::class, function ($mock) {
            $mock->shouldReceive('getInfo')
                ->once()
                ->andReturn([
                    'success' => false,
                    'message' => 'Connection timeout',
                ]);

            $mock->shouldReceive('getStatus')
                ->once()
                ->andReturn([
                    'success' => false,
                    'message' => 'Connection timeout',
                ]);

            $mock->shouldReceive('getLampStatus')
                ->once()
                ->andReturn([
                    'success' => false,
                    'message' => 'Connection timeout',
                ]);

            $mock->shouldReceive('getErrorStatus')
                ->once()
                ->andReturn([
                    'success' => false,
                    'message' => 'Connection timeout',
                ]);
        });

        $response = $this->getJson("/api/projectors/{$projector->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $data = $response->json('data');
        
        // Vérifier que le projecteur est marqué comme hors ligne
        $this->assertFalse($data['is_online']);
        $this->assertNull($data['live_status']);
        $this->assertNull($data['live_info']);
    }

    /**
     * Test que l'endpoint retourne 404 pour un projecteur inexistant
     */
    public function test_show_endpoint_returns_404_for_nonexistent_projector(): void
    {
        $response = $this->getJson('/api/projectors/99999');

        $response->assertStatus(404);
    }

    /**
     * Test la structure complète des données retournées
     */
    public function test_show_endpoint_returns_complete_data_structure(): void
    {
        $projector = Projector::factory()->create();

        $this->mock(ProjectorService::class, function ($mock) {
            $mock->shouldReceive('getInfo')->andReturn(['success' => true, 'data' => []]);
            $mock->shouldReceive('getStatus')->andReturn(['success' => true, 'data' => []]);
            $mock->shouldReceive('getLampStatus')->andReturn(['success' => true, 'data' => []]);
            $mock->shouldReceive('getErrorStatus')->andReturn(['success' => true, 'data' => []]);
        });

        $response = $this->getJson("/api/projectors/{$projector->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'ip_address',
                    'port',
                    'location',
                    'manufacturer',
                    'model',
                    'is_active',
                    'created_at',
                    'updated_at',
                    'live_status',
                    'live_info',
                    'lamp_status',
                    'error_status',
                    'is_online',
                    'last_check',
                ],
            ]);
    }

    /**
     * Test que last_check contient un timestamp valide
     */
    public function test_show_endpoint_includes_valid_timestamp(): void
    {
        $projector = Projector::factory()->create();

        $this->mock(ProjectorService::class, function ($mock) {
            $mock->shouldReceive('getInfo')->andReturn(['success' => false]);
            $mock->shouldReceive('getStatus')->andReturn(['success' => false]);
            $mock->shouldReceive('getLampStatus')->andReturn(['success' => false]);
            $mock->shouldReceive('getErrorStatus')->andReturn(['success' => false]);
        });

        $response = $this->getJson("/api/projectors/{$projector->id}");

        $data = $response->json('data');
        
        // Vérifier que last_check est un timestamp ISO 8601 valide
        $this->assertNotNull($data['last_check']);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/',
            $data['last_check']
        );
    }
}
