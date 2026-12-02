<?php

namespace Tests\Feature\Api;

use App\Models\Salon;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ServiceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin-test@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $admin->forceFill([
            'role' => 'admin',
        ])->save();

        $this->actingAs($admin, 'api');
    }

    public function createSalon(): Salon
    {
        return Salon::create([
	    'name' => 'Grožio studija Vilnius',
	    'address' => 'Gedimino pr. 10, Vilnius',
	]);
    }

    private function createService(Salon $salon): Service
    {
	return Service::create([
	    'salon_id' => $salon->id,
	    'name' => 'Moteriškas kirpimas',
	    'description' => 'Plaukų kirpimas ir formavimas',
	    'duration_minutes' => 45,
	    'price' => 30.00,
	]);
    }

    public function test_can_list_services(): void
{
    $salon = Salon::create([
        'name' => 'Test Salon',
        'address' => 'Test Address',
        'phone' => '+37060000000',
        'email' => 'service-test@example.com',
        'description' => 'Test description',
    ]);

    Service::create([
        'salon_id' => $salon->id,
        'name' => 'Moteriškas kirpimas',
        'description' => 'Test service',
        'duration_minutes' => 45,
        'price' => 30.00,
    ]);

    $response = $this->getJson('/api/services');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Moteriškas kirpimas')
        ->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
}

    public function test_can_create_a_service(): void
    {
	$salon = $this->createSalon();

	$response = $this->postJson('/api/services', [
	    'salon_id' => $salon->id,
	    'name' => 'Manikiūras',
	    'description' => 'Nagų priežiūra',
	    'duration_minutes' => 60,
	    'price' => 25.00,
	]);

	$response->assertCreated()
	    ->assertJsonPath('name', 'Manikiūras')
	    ->assertJsonPath('salon.id', $salon->id);

	$this->assertDatabaseHas('services', [
	    'salon_id' => $salon->id,
	    'name' => 'Manikiūras',
	]);
    }

    public function test_cannot_create_a_service_without_required_fields(): void
    {
	$response = $this->postJson('/api/services', []);

	$response->assertUnprocessable()
	    ->assertJsonValidationErrors([
		'salon_id',
		'name',
		'duration_minutes',
		'price',
	    ]);
    }

    public function test_cannot_create_a_service_for_a_nonexistent_salon(): void
    {
	$response = $this->postJson('/api/services', [
	    'salon_id' => 99999,
	    'name' => 'Manikiūras',
	    'duration_minutes' => 60,
	    'price' => 25.00,
	]);

	$response->assertUnprocessable()
	    ->assertJsonValidationErrors(['salon_id']);
    }

    public function test_return_404_for_a_missing_service(): void
    {
	$response = $this->getJson('/api/services/99999');

	$response->assertNotFound();
    }

    public function test_can_update_a_service(): void
    {
	$salon = $this->createSalon();
	$service = $this->createService($salon);

	$response = $this->patchJson(
	    "/api/services/{$service->id}",
	    ['price' => 35.00]
	);

	$response->assertOk()
	    ->assertJsonPath('price', '35.00');

	$this->assertDatabaseHas('services', [
	    'id' => $service->id,
	    'price' => 35.00,
	]);
    }

    public function test_can_delete_a_service(): void
    {
	$salon = $this->createSalon();
	$service =$this->createService($salon);

	$response = $this->deleteJson("/api/services/{$service->id}");

	$response->assertNoContent();

	$this->assertDatabaseMissing('services', [
	    'id' => $service->id,
	]);
    }

    public function test_can_list_services_for_a_salon(): void
{
    $salon = Salon::create([
        'name' => 'Test Salon',
        'address' => 'Test Address',
    ]);

    $service = Service::create([
        'salon_id' => $salon->id,
        'name' => 'Moteriškas kirpimas',
        'description' => 'Test service',
        'duration_minutes' => 45,
        'price' => 30.00,
    ]);

    $response = $this->getJson("/api/salons/{$salon->id}/services");

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.salon_id', $salon->id)
        ->assertJsonPath('data.0.name', 'Moteriškas kirpimas')
        ->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
}

    public function test_returns_404_when_listing_services_for_a_missing_salon(): void
    {
	    $response = $this->getJson('/api/salons/99999/services');

	    $response->assertNotFound();
    }

    private function authenticateAsRole(string $role, ?int $salonId = null): void
    {
        $user =User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '-service-test@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'role' => $role,
            'salon_id' => $salonId,
        ])->save();

        $this->actingAs($user, 'api');
    }

    public function test_client_cannot_create_a_service(): void
    {
        $salon = $this->createSalon();

        $this->authenticateAsRole('client');

        $response = $this->postJson('/api/services', [
            'salon_id' => $salon->id,
            'name' => 'Manikiūras',
            'description' => 'Nagų priežiūra',
            'duration_minutes' => 60,
            'price' => 25.00,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('services', [
            'salon_id' => $salon->id,
            'name' => 'Manikiūras',
        ]);
    }

    public function test_employee_cannot_create_a_service_for_another_salon(): void
    {
        $ownSalon = $this->createSalon();

        $otherSalon = Salon::create([
            'name' => 'Kitas salonas',
            'address' => 'Kaunas',
        ]);

        $this->authenticateAsRole('employee', $ownSalon->id);

        $response = $this->postJson('/api/services', [
            'salon_id' => $otherSalon->id,
            'name' => 'Maikiūras',
            'description' => 'Nagų priežiūra',
            'duration_minutes' => 60,
            'price' => 25.00,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('services', [
            'salon_id' => $otherSalon->id,
            'name' => 'Manikiūras',
        ]);
    }

    public function test_employee_can_create_a_service_for_own_salon(): void
    {
        $salon = $this->createSalon();

        $this->authenticateAsRole('employee', $salon->id);

        $response = $this->postJson('/api/services', [
            'salon_id' => $salon->id,
            'name' => 'Manikiūras',
            'description' => 'Nagų priežiūra',
            'duration_minutes' => 60,
            'price' => 25.00,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('services', [
            'salon_id' => $salon->id,
            'name' => 'Manikiūras',
        ]);
    }

    public function test_client_cannot_update_a_service(): void
    {
        $salon = $this->createSalon();
        $service = $this->createService($salon);

        $this->authenticateAsRole('client');

        $response = $this->patchJson("/api/services/{$service->id}", [
            'price' => 10.00,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'price' => 30.00,
        ]);
    }

    public function test_employee_cannot_update_a_service_from_another_salon(): void
    {
        $ownSalon = $this->createSalon();

        $otherSalon = Salon::create([
            'name' => 'Kitas salonas',
            'address' => 'Kaunas',
        ]);

        $service = $this->createService($otherSalon);

        $this->authenticateAsRole('employee', $ownSalon->id);

        $response = $this->patchJson("/api/services/{$service->id}", [
            'price' => 10.00,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'price' => 30.00,
        ]);
    }

    public function test_employee_cannot_move_service_to_another_salon(): void
    {
        $ownSalon = $this->createSalon();

        $otherSalon = Salon::create([
            'name' =>'Kitas salonas',
            'address' => 'Kaunas',
        ]);

        $service = $this->createService($ownSalon);

        $this->authenticateAsRole('employee', $ownSalon->id);

        $response = $this->patchJson("/api/services/{$service->id}", [
            'salon_id' => $otherSalon->id,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'salon_id' => $ownSalon->id,
        ]);
    }

    public function test_client_cannot_delete_a_service(): void
    {
        $salon = $this->createSalon();
        $service = $this->createService($salon);

        $this->authenticateAsRole('client');

        $response = $this->deleteJson("/api/services/{$service->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
        ]);
    }

    public function test_employee_cannot_delete_a_service_from_another_salon(): void
    {
        $ownSalon = $this->createSalon();

        $otherSalon = Salon::create([
            'name' => 'Kitas salonas',
            'address' => 'Kaunas',
        ]);

        $service = $this->createService($otherSalon);

        $this->authenticateAsRole('employee', $ownSalon->id);

        $response = $this->deleteJson("/api/services/{$service->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
        ]);
    }

    public function test_employee_can_delete_a_service_from_own_salon(): void
    {
        $salon = $this->createSalon();
        $service = $this->createService($salon);

        $this->authenticateAsRole('employee', $salon->id);

        $response = $this->deleteJson("/api/services/{$service->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('services', [
            'id' => $service->id,
        ]);
    }
}
