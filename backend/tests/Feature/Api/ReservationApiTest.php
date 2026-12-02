<?php

namespace Tests\Feature\Api;

use App\Models\Reservation;
use App\Models\Salon;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ReservationApiTest extends TestCase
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

    public function createService(): Service
    {
        $salon = Salon::create([
	    'name' => 'Grožio studija Vilnius',
	    'address' => 'Gedimino pr. 10, Vilnius',
	]);

        return Service::create([
	    'salon_id' => $salon->id,
	    'name' => 'Moteriškas kirpimas',
	    'description' => 'Plaukų kirpimas ir formavimas',
	    'duration_minutes' => 45,
	    'price' => 30.00,
	]);
    }

    private function createReservation(Service $service): Reservation
    {
	return Reservation::create([
	    'service_id' => $service->id,
	    'client_name' => 'Aistė Petrauskaitė',
	    'client_email' => 'aiste@example.com',
	    'client_phone' => '+37061111111',
	    'reservation_datetime' => '2027-01-15 10:00:00',
	    'status' => 'pending',
	    'notes' => 'Pirmas apsilankymas',
	]);
    }

    public function test_can_list_reservations(): void
{
    $salon = Salon::create([
        'name' => 'Test Salon',
        'address' => 'Test Address',
        'phone' => '+37060000000',
        'email' => 'reservation-test@example.com',
        'description' => 'Test description',
    ]);

    $service = Service::create([
        'salon_id' => $salon->id,
        'name' => 'Moteriškas kirpimas',
        'description' => 'Test service',
        'duration_minutes' => 45,
        'price' => 30.00,
    ]);

    Reservation::create([
        'service_id' => $service->id,
        'client_name' => 'Aistė Petrauskaitė',
        'client_email' => 'aiste@example.com',
        'client_phone' => '+37061111111',
        'reservation_datetime' => now()->addDays(2),
        'status' => 'confirmed',
        'notes' => 'Test reservation',
    ]);

    $response = $this->getJson('/api/reservations');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.client_name', 'Aistė Petrauskaitė')
        ->assertJsonPath('data.0.service.id', $service->id)
        ->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
}

    public function test_can_create_a_reservation(): void
    {
	$service = $this->createService();

	$response =$this->postJson('/api/reservations', [
	    'service_id' => $service->id,
	    'client_name' => 'Jonas Jonaitis',
	    'client_email' => 'jonas@example.com',
	    'client_phone' => '+37060000000',
	    'reservation_datetime' => '2027-02-15 12:00:00',
	    'notes' => 'Pirmas vizitas',
	]);

	$response->assertCreated()
	    ->assertJsonPath('client_name', 'Jonas Jonaitis')
	    ->assertJsonPath('service.id', $service->id)
	    ->assertJsonPath('service.salon.id', $service->salon_id);

	$this->assertDatabaseHas('reservations', [
	    'service_id' => $service->id,
	    'client_email' => 'jonas@example.com',
	]);
    }

    public function test_cannot_create_a_reservation_without_required_fields(): void
    {
	$response = $this->postJson('/api/reservations', []);

	$response->assertUnprocessable()
	    ->assertJsonValidationErrors([
	    	'service_id',
		'client_name',
		'client_email',
		'reservation_datetime',
	    ]);
    }

    public function test_cannot_create_a_reservation_for_a_nonexistent_service(): void
    {
	$response = $this->postJson('/api/reservations', [
	    'service_id' => 99999,
	    'client_name' => 'Jonas Jonaitis',
	    'client_email' => 'jonas@example.com',
	    'reservation_datetime' => '2027-02-15 12:00:00',
	]);

	$response->assertUnprocessable()
	    ->assertJsonValidationErrors(['service_id']);
    }

    public function test_cannot_create_a_reservation_in_the_past(): void
    {
	$service = $this->createService();

	$response = $this->postJson('/api/reservations', [
	    'service_id' => $service->id,
	    'client_name' => 'Jonas Jonaitis',
	    'client_email' => 'jonas@example.com',
	    'reservation_datetime' => '2020-01-01 10:00:00',
	]);

	$response->assertUnprocessable()
	    ->assertJsonValidationErrors(['reservation_datetime']);
    }

    public function test_returns_404_for_a_missing_reservation(): void
    {
	$response = $this->getJson('/api/reservations/99999');

	$response->assertNotFound();
    }

    public function test_can_update_a_reservation(): void
    {
	$service = $this->createService();
	$reservation = $this->createReservation($service);

	$response = $this->patchJson(
	    "/api/reservations/{$reservation->id}",
	    ['status' => 'confirmed']
	);

	$response->assertOk()
	    ->assertJsonPath('status', 'confirmed');

	$this->assertDatabaseHas('reservations', [
	    'id' => $reservation->id,
	    'status' => 'confirmed',
	]);
    }

    public function test_can_delete_a_reservation(): void
    {
	$service = $this->createService();
	$reservation = $this->createReservation($service);

	$response = $this->deleteJson(
	    "/api/reservations/{$reservation->id}"
	);

  	$response->assertNoContent();

	$this->assertDatabaseMissing('reservations', [
	    'id' => $reservation->id,
	]);
    }

	public function test_can_list_reservations_for_a_service_within_a_salon(): void
{
    $service = $this->createService();
    $reservation = $this->createReservation($service);

    $response = $this->getJson(
        "/api/salons/{$service->salon_id}/services/{$service->id}/reservations"
    );

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $reservation->id)
        ->assertJsonPath('data.0.service.id', $service->id)
        ->assertJsonPath('data.0.service.salon.id', $service->salon_id)
        ->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
}

    public function test_returns_404_when_service_does_not_belong_to_salon(): void
    {
        $service = $this->createService();

        $anotherSalon = Salon::create([
            'name' => 'Another Salon',
            'address' => 'Another Address',
        ]);

        $response = $this->getJson(
            "/api/salons/{$anotherSalon->id}/services/{$service->id}/reservations"
        );

        $response->assertNotFound();
    }

    private function authenticateAsRole(string $role, ?int $salonId = null): User
    {
        $user = User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '-reservation-test-' . (User::count() + 1) . '@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'role' => $role,
            'salon_id' => $salonId,
        ])->save();

        $this->actingAs($user, 'api');

        return $user;
    }

    public function test_client_can_only_list_own_reservations(): void
    {
        $service = $this->createService();

        $firstClient =$this->authenticateAsRole('client');

        $firstReservation = Reservation::create([
            'user_id' => $firstClient->id,
            'service_id' => $service->id,
            'client_name' => 'Pirmas klientas',
            'client_email' => 'first@example.com',
            'client_phone' => '+37060000001',
            'reservation_datetime' => '2027-01-15 10:00:00',
            'status' => 'pending',
        ]);

        $secondClient = $this->authenticateAsRole('client');

        Reservation::create([
            'user_id' => $secondClient->id,
            'service_id' => $service->id,
            'client_name' => 'Antras klientas',
            'client_email' => 'second@example.com',
            'client_phone' => '+37060000002',
            'reservation_datetime' => '2027-01-16 10:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($firstClient, 'api');

        $response = $this->getJson('/api/reservations');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstReservation->id)
            ->assertJsonPath('data.0.client_name', 'Pirmas klientas');
    }

    public function test_client_cannot_view_another_clients_reservation(): void
    {
        $service = $this->createService();

        $firstClient = $this->authenticateAsRole('client');

        $secondClient= $this->authenticateAsRole('client');

        $reservation = Reservation::create([
            'user_id' => $secondClient->id,
            'service_id' => $service->id,
            'client_name' => 'Kitas klientas',
            'client_email' => 'other@example.com',
            'client_phone' => '+37060000002',
            'reservation_datetime' => '2027-01-16 10:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($firstClient, 'api');

        $response = $this->getJson("/api/reservations/{$reservation->id}");

        $response->assertForbidden();
    }

    public function test_employee_can_only_list_reservations_from_own_salon(): void
    {
        $ownService = $this->createService();
        $otherService = $this->createService();

        $ownReservation = $this->createReservation($ownService);

        $this->createReservation($otherService);

        $this->authenticateAsRole('employee', $ownService->salon_id);

        $response = $this->getJson('/api/reservations');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownReservation->id);
    }

    public function test_employee_cannot_view_reservation_from_another_salon(): void
    {
        $ownService = $this->createService();
        $otherService = $this->createService();

        $otherReservation = $this->createReservation($otherService);

        $this->authenticateAsRole('employee', $ownService->salon_id);

        $response = $this->getJson(
            "/api/reservations/{$otherReservation->id}"
        );

        $response->assertForbidden();
    }

    public function test_client_cannot_update_another_clients_reservation(): void
    {
        $service = $this->createService();

        $firstClient = $this->authenticateAsRole('client');
        $secondClient = $this->authenticateAsRole('client');

        $reservation = Reservation::create([
            'user_id' => $secondClient->id,
            'service_id' => $service->id,
            'client_name' => 'Kitas klientas',
            'client_email' => 'other@example.com',
            'client_phone' => '+37060000002',
            'reservation_datetime' => '2027-01-16 10:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($firstClient, 'api');

        $response = $this->patchJson("/api/reservations/{$reservation->id}", [
            'client_phone' => '+37060000003',
        ]);

         $response->assertForbidden();

         $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'client_phone' => '+37060000002',
         ]);
    }

    public function test_employee_cannot_update_reservation_from_another_salon(): void
    {
        $ownService = $this->createService();
        $otherService = $this->createService();

        $reservation = $this->createReservation($otherService);

        $this->authenticateAsRole('employee', $ownService->salon_id);

        $response = $this->patchJson("/api/reservations/{$reservation->id}", [
            'notes' => 'Pakeistos pastabos',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'notes' => 'Pirmas apsilankymas',
        ]);
    }

    public function test_client_cannot_delete_another_clients_reservation(): void
    {
        $service = $this->createService();

        $firstClient = $this->authenticateAsRole('client');
        $secondClient = $this->authenticateAsRole('client');

        $reservation = Reservation::create([
            'user_id' => $secondClient->id,
            'service_id' => $service->id,
            'client_name' => 'Kitas klientas',
            'client_email' => 'other@example.com',
            'client_phone' => '+37060000002',
            'reservation_datetime' => '2027-01-16 10:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($firstClient, 'api');

        $response = $this->deleteJson("/api/reservations/{$reservation->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
        ]);
    }

    public function test_employee_cannot_delete_reservation_from_another_salon():void
    {
        $ownService = $this->createService();
        $otherService = $this->createService();

        $reservation = $this->createReservation($otherService);

        $this->authenticateAsRole('employee', $ownService->salon_id);

        $response = $this->deleteJson("/api/reservations/{$reservation->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
        ]);
    }

    public function test_client_can_view_own_reservation(): void
    {
        $service = $this->createService();

        $client = $this->authenticateAsRole('client');

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'service_id' => $service->id,
            'client_name' => 'Mano rezervacija',
            'client_email' => 'my-reservation@example.com',
            'client_phone' => '+37060000001',
            'reservation_datetime' => '2027-01-15 10:00:00',
            'status' => 'pending',
        ]);

        $response = $this->getJson("/api/reservations/{$reservation->id}");

        $response->assertOk()
            ->assertJsonPath('id', $reservation->id)
            ->assertJsonPath('client_name', 'Mano rezervacija');
    }

    public function test_employee_can_view_reservation_from_own_salon(): void
    {
        $service = $this->createService();
        $reservation =$this->createReservation($service);

        $this->authenticateAsRole('employee', $service->salon_id);

        $response =$this->getJson("/api/reservations/{$reservation->id}");

        $response->assertOk()
            ->assertJsonPath('id', $reservation->id);
    }
}
