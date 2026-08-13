<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_relationships_and_casts_are_configured(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $expense = Expense::factory()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'amount' => 1250.5,
        ]);
        $auditLog = AuditLog::factory()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
        ]);

        $this->assertTrue($company->users->contains($user));
        $this->assertTrue($company->expenses->contains($expense));
        $this->assertTrue($company->auditLogs->contains($auditLog));
        $this->assertTrue($user->expenses->contains($expense));
        $this->assertSame($company->id, $expense->company->id);
        $this->assertSame($user->id, $expense->user->id);
        $this->assertSame('1250.50', $expense->amount);
        $this->assertIsArray($auditLog->changes);
    }
}
