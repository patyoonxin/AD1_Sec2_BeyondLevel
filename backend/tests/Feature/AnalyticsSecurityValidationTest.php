<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnalyticsSecurityValidationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = new User();
        $user->forceFill([
            'name' => ucfirst($role) . ' Tester',
            'email' => $role . '@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
        $user->save();

        return $user;
    }

    public function test_unauthenticated_requests_to_analytics_and_chatbot_return_401(): void
    {
        $this->getJson('/api/admin/analytics/generate')->assertStatus(401);
        $this->getJson('/api/admin/analytics/summary')->assertStatus(401);
        $this->postJson('/api/admin/analytics/export', ['format' => 'pdf'])->assertStatus(401);
        $this->getJson('/api/admin/chatbot/analyze')->assertStatus(401);
    }

    public function test_non_admin_user_is_forbidden_with_403(): void
    {
        $regularUser = $this->makeUser('user');
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/admin/analytics/generate')->assertStatus(403);
        $this->getJson('/api/admin/chatbot/analyze')->assertStatus(403);
    }

    public function test_invalid_report_type_and_date_range_return_422(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/analytics/generate?type=invalid_type')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);

        $this->getJson('/api/admin/analytics/generate?start_date=2026-11-20&end_date=2026-11-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end_date']);

        $this->postJson('/api/admin/analytics/export', [
            'format' => 'xlsx',
            'type' => 'monthly',
        ])->assertStatus(422)->assertJsonValidationErrors(['format']);
    }

    public function test_authenticated_admin_can_access_analytics_and_chatbot_endpoints(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/analytics/summary')->assertStatus(200);
        $this->getJson('/api/admin/analytics/generate?type=monthly&months=6')->assertStatus(200);
        $this->postJson('/api/admin/analytics/export', [
            'format' => 'pdf',
            'type' => 'monthly',
        ])->assertStatus(200);
        $this->getJson('/api/admin/chatbot/analyze')->assertStatus(200);
    }
}
