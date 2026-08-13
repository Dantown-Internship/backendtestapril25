<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_only_sees_their_own_companys_expenses(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->for($companyA)->admin()->create();
        Expense::factory(3)->for($companyA)->for($userA)->create();

        $userB = User::factory()->for($companyB)->admin()->create();
        Expense::factory(2)->for($companyB)->for($userB)->create();

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/expenses');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_a_user_cannot_update_another_companys_expense(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->for($companyA)->admin()->create();

        $userB = User::factory()->for($companyB)->admin()->create();
        $expense = Expense::factory()->for($companyB)->for($userB)->create();

        Sanctum::actingAs($userA);

        $response = $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Hijacked']);

        $response->assertNotFound();
    }

    public function test_an_admin_cannot_see_another_companys_users(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $userA = User::factory()->for($companyA)->admin()->create();
        User::factory()->for($companyB)->count(2)->create();

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/users');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
