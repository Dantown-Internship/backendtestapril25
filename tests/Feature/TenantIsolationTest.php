<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Expense;

class TenantIsolationTest extends ApiTestCase
{
    private function twoTenants(): array
    {
        $acme = $this->createCompany(['name' => 'Acme']);
        $globex = $this->createCompany(['name' => 'Globex']);

        return [
            'acme' => $acme,
            'globex' => $globex,
            'acmeAdmin' => $this->userFor($acme, Role::Admin),
            'acmeEmployee' => $this->userFor($acme),
            'globexAdmin' => $this->userFor($globex, Role::Admin),
            'globexEmployee' => $this->userFor($globex),
        ];
    }

    public function test_expense_list_contains_no_foreign_expenses(): void
    {
        $t = $this->twoTenants();
        $this->actingAsUser($t['acmeEmployee']);

        $own = Expense::factory()->forUser($t['acmeEmployee'])->create();
        $foreign = Expense::factory()->forUser($t['globexEmployee'])->create();

        $response = $this->getJson('/api/v1/expenses')->assertOk();

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertContains($own->id, $ids);
        $this->assertNotContains($foreign->id, $ids);
    }

    public function test_manager_cannot_update_another_company_expense(): void
    {
        $t = $this->twoTenants();
        $acmeManager = $this->userFor($t['acme'], Role::Manager);
        $this->actingAsUser($acmeManager);

        $foreign = Expense::factory()->forUser($t['globexEmployee'])->create();

        $this->putJson("/api/v1/expenses/{$foreign->id}", ['title' => 'hacked'])
            ->assertNotFound();

        $this->assertDatabaseHas('expenses', ['id' => $foreign->id, 'title' => $foreign->title]);
    }

    public function test_admin_cannot_delete_another_company_expense(): void
    {
        $t = $this->twoTenants();
        $this->actingAsUser($t['acmeAdmin']);

        $foreign = Expense::factory()->forUser($t['globexEmployee'])->create();

        $this->deleteJson("/api/v1/expenses/{$foreign->id}")->assertNotFound();

        $this->assertDatabaseHas('expenses', ['id' => $foreign->id, 'deleted_at' => null]);
    }

    public function test_admin_cannot_update_another_company_user_role(): void
    {
        $t = $this->twoTenants();
        $this->actingAsUser($t['acmeAdmin']);

        $this->putJson("/api/v1/users/{$t['globexEmployee']->id}", ['role' => 'Manager'])
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $t['globexEmployee']->id,
            'role' => 'Employee',
        ]);
    }

    public function test_user_listing_contains_no_foreign_users(): void
    {
        $t = $this->twoTenants();
        $this->actingAsUser($t['acmeAdmin']);

        $response = $this->getJson('/api/v1/users')->assertOk();

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertContains($t['acmeEmployee']->id, $ids);
        $this->assertNotContains($t['globexAdmin']->id, $ids);
    }
}
