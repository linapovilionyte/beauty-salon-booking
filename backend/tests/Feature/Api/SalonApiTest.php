<?php

namespace Tests\Feature\Api;

use App\Models\Salon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SalonApiTest extends TestCase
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

    private function authenticateAsRole(string $role): void
    {
        $user = User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '-test@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $user->forceFill([
            'role' => $role,
        ])->save();

        $this->actingAs($user, 'api');
    }

    public function test_can_list_salons(): void
    {
        Salon::create([
            'name' => 'Test Salon',
            'address' => 'Test Address',
            'phone' => '+37060000000',
            'email' => 'test@example.com',
            'description' => 'Test description',
        ]);

        $response = $this->getJson('/api/salons');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_can_create_a_salon(): void
    {
        $response = $this->postJson('/api/salons', [
            'name' => 'Grožio studija Kaunas',
            'address' => 'Laisvės al. 15, Kaunas',
            'email' => 'info@example.com',
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Grožio studija Kaunas');

        $this->assertDatabaseHas('salons', [
            'name' => 'Grožio studija Kaunas',
        ]);
    }

    public function test_cannot_create_a_salon_without_required_fields(): void
    {
        $response = $this->postJson('/api/salons/', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'address']);
    }

    public function test_returns_404_for_a_missing_salon(): void
    {
        $response = $this->getJson('/api/salons/99999');

        $response->assertNotFound();
    }

    public function test_can_update_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Senas pavadinimas',
            'address' => 'Vilnius',
        ]);

        $response = $this->patchJson(
            "/api/salons/{$salon->id}",
            ['name' => 'Naujas pavadinimas']
        );

        $response->assertOk()
            ->assertJsonPath('name', 'Naujas pavadinimas');

        $this->assertDatabaseHas('salons', [
               'id' => $salon->id,
            'name' => 'Naujas pavadinimas',
        ]);
    }

    public function test_can_delete_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Trinama studija',
            'address' => 'Kaunas',
        ]);

        $response = $this->deleteJson("/api/salons/{$salon->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('salons', [
            'id' => $salon->id,
        ]);
    }

    public function test_client_cannot_create_a_salon(): void
    {
        $this->authenticateAsRole('client');

        $response = $this->postJson('/api/salons', [
            'name' => 'Naujas salonas',
            'address' => 'Vilnius',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('salons', [
            'name' => 'Naujas salonas',
        ]);
    }

    public function test_employee_cannot_create_a_salon(): void
    {
        $this->authenticateAsRole('employee');

        $response = $this->postJson('/api/salons', [
            'name' => 'Darbuotojo salonas',
            'address' => 'Kaunas',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('salons', [
            'name' => 'Darbuotojo salonas',
        ]);
    }

    public function test_client_cannot_update_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Esamas salonas',
            'address' => 'Vilnius',
        ]);

        $this->authenticateAsRole('client');

        $response = $this->patchJson("/api/salons/{$salon->id}", [
            'name' => 'Pakeistas pavadinimas',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('salons', [
            'id' => $salon->id,
            'name' => 'Esamas salonas',
        ]);
    }

    public function test_client_cannot_delete_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Saugomas salonas',
            'address' => 'Vilnius',
        ]);

        $this->authenticateAsRole('client');

        $response = $this->deleteJson("/api/salons/{$salon->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('salons', [
            'id' => $salon->id,
        ]);
    }

    public function test_employee_cannot_delete_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Saugomas salonas darbuotojui',
            'address' => 'Kaunas',
        ]);

        $this->authenticateAsRole('employee');

        $response = $this->deleteJson("/api/salons/{$salon->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('salons', [
            'id' => $salon->id,
        ]);
    }

    public function test_employee_cannot_update_a_salon(): void
    {
        $salon = Salon::create([
            'name' => 'Esamas salonas darbuotojui',
            'address' => 'Kaunas',
        ]);

        $this->authenticateAsRole('employee');

        $response = $this->patchJson("/api/salons/{$salon->id}", [
            'name' => 'Pakeistas pavadinimas',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('salons', [
            'id' => $salon->id,
            'name' => 'Esamas salonas darbuotojui',
        ]);
    }
}
