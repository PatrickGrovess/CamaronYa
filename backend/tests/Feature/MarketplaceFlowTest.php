<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\JobOffer;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->category = Category::create(['name' => 'Oficios', 'slug' => 'oficios', 'description' => 'Trabajos técnicos', 'icon' => 'hammer', 'is_active' => true]);
    }

    private function account(string $role, string $email): User
    {
        return User::factory()->create(['name' => ucfirst($role).' Demo', 'email' => $email, 'role' => $role, 'status' => 'active']);
    }

    private function worker(string $email): User
    {
        $worker = $this->account('worker', $email);
        $worker->workerProfile()->create(['category_id' => $this->category->id, 'biography' => 'Profesional con experiencia en trabajos residenciales.', 'experience_years' => 5,
            'province' => 'Panamá', 'location' => 'Bella Vista', 'hourly_rate' => '12.50', 'availability' => true]);
        return $worker;
    }

    private function offer(User $client, string $title = 'Reparación de tubería'): JobOffer
    {
        return $client->jobOffers()->create(['category_id' => $this->category->id, 'title' => $title,
            'description' => 'Necesito reparar una tubería de agua en la cocina.', 'province' => 'Panamá', 'location' => 'Bella Vista',
            'budget' => '25.00', 'scheduled_date' => now()->addDays(3)->toDateString(), 'requirements' => 'Traer herramientas básicas.', 'status' => 'open']);
    }

    public function test_public_registration_hashes_password_and_does_not_allow_admin_role(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'Nuevo Profesional', 'email' => 'nuevo@example.test', 'role' => 'worker', 'password' => 'Demo2026!', 'password_confirmation' => 'Demo2026!'])
            ->assertCreated()->assertJsonPath('data.role', 'worker');
        $this->assertDatabaseHas('users', ['email' => 'nuevo@example.test', 'role' => 'worker']);
        $this->assertDatabaseHas('worker_profiles', ['user_id' => User::where('email', 'nuevo@example.test')->value('id')]);
        $this->assertTrue(Hash::check('Demo2026!', User::where('email', 'nuevo@example.test')->first()->password));
        $this->postJson('/api/auth/register', ['name' => 'Admin Falso', 'email' => 'fake-admin@example.test', 'role' => 'admin', 'password' => 'Demo2026!', 'password_confirmation' => 'Demo2026!'])
            ->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'fake-admin@example.test']);
    }

    public function test_login_and_private_routes_require_authentication_and_roles(): void
    {
        $client = $this->account('client', 'client@example.test');
        $this->getJson('/api/dashboard')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $client->email, 'password' => 'password'])->assertOk()->assertJsonPath('data.id', $client->id);
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.email', $client->email);
        $this->actingAs($client)->getJson('/api/admin/users')->assertForbidden();
        $this->actingAs($this->worker('role-worker@example.test'))->postJson('/api/jobs', [])->assertForbidden();
    }

    public function test_admin_can_create_edit_and_delete_category(): void
    {
        $admin = $this->account('admin', 'admin@example.test');
        $this->actingAs($admin)->postJson('/api/admin/categories', ['name' => 'Jardinería', 'description' => 'Cuidado de jardines', 'icon' => 'house'])
            ->assertCreated()->assertJsonPath('data.slug', 'jardineria');
        $category = Category::where('slug', 'jardineria')->firstOrFail();
        $this->actingAs($admin)->putJson('/api/admin/categories/'.$category->id, ['name' => 'Jardines y patios'])->assertOk()->assertJsonPath('data.slug', 'jardines-y-patios');
        $this->actingAs($admin)->deleteJson('/api/admin/categories/'.$category->id)->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_offer_creation_duplicate_application_and_owner_restrictions(): void
    {
        $client = $this->account('client', 'publisher@example.test'); $otherClient = $this->account('client', 'other-publisher@example.test'); $worker = $this->worker('candidate@example.test');
        $payload = ['category_id' => $this->category->id, 'title' => 'Reparación de tubería', 'description' => 'Necesito reparar una tubería de agua en la cocina.',
            'province' => 'Panamá', 'location' => 'Bella Vista', 'budget' => 25, 'scheduled_date' => now()->addDays(3)->toDateString(), 'requirements' => 'Herramientas básicas.'];
        $this->actingAs($client)->postJson('/api/jobs', $payload)->assertCreated()->assertJsonPath('data.status', 'open');
        $offer = JobOffer::firstOrFail(); $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'client_id' => $client->id, 'budget' => '25.00']);
        $application = ['message' => 'Tengo cinco años de experiencia en reparaciones residenciales.'];
        $this->actingAs($worker)->postJson('/api/jobs/'.$offer->id.'/applications', $application)->assertCreated();
        $this->actingAs($worker)->postJson('/api/jobs/'.$offer->id.'/applications', $application)->assertUnprocessable();
        $this->actingAs($otherClient)->putJson('/api/jobs/'.$offer->id, [...$payload, 'title' => 'Cambiar título'])->assertForbidden();
        $this->actingAs($otherClient)->getJson('/api/jobs/'.$offer->id)->assertOk()->assertJsonMissingPath('data.client.email');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_complete_contract_flow_calculates_demo_fees_and_creates_review_once(): void
    {
        $client = $this->account('client', 'flow-client@example.test'); $worker = $this->worker('flow-worker@example.test'); $other = $this->worker('other-worker@example.test');
        $offer = $this->offer($client);
        $application = Application::create(['job_offer_id' => $offer->id, 'worker_id' => $worker->id, 'message' => 'Tengo experiencia con reparaciones de plomería.', 'status' => 'pending']);
        $otherApplication = Application::create(['job_offer_id' => $offer->id, 'worker_id' => $other->id, 'message' => 'Puedo asistir durante la fecha solicitada.', 'status' => 'pending']);

        $this->actingAs($client)->postJson('/api/applications/'.$application->id.'/accept')->assertCreated()->assertJsonPath('data.status', 'assigned');
        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'status' => 'assigned']);
        $this->assertDatabaseHas('applications', ['id' => $otherApplication->id, 'status' => 'rejected']);
        $contractId = \App\Models\Contract::where('job_offer_id', $offer->id)->value('id');
        $this->assertDatabaseHas('payments', ['contract_id' => $contractId, 'amount' => '25.00', 'client_fee' => '2.00', 'worker_fee' => '1.00',
            'platform_commission' => '3.00', 'worker_amount' => '24.00', 'status' => 'simulated', 'mode' => 'demo']);
        $this->actingAs($client)->postJson('/api/applications/'.$otherApplication->id.'/accept')->assertUnprocessable();
        $this->assertSame(1, Payment::where('contract_id', $contractId)->count());

        $this->actingAs($other)->postJson('/api/contracts/'.$contractId.'/start')->assertForbidden();
        $this->actingAs($worker)->postJson('/api/contracts/'.$contractId.'/complete')->assertUnprocessable();
        $this->actingAs($worker)->postJson('/api/contracts/'.$contractId.'/start')->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->actingAs($worker)->postJson('/api/contracts/'.$contractId.'/complete')->assertOk()->assertJsonPath('data.status', 'awaiting_confirmation');
        $this->actingAs($client)->postJson('/api/contracts/'.$contractId.'/confirm')->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'status' => 'completed']);
        $this->actingAs($client)->postJson('/api/contracts/'.$contractId.'/reviews', ['rating' => 5, 'comment' => 'Excelente trabajo y muy puntual.'])->assertCreated();
        $this->actingAs($client)->postJson('/api/contracts/'.$contractId.'/reviews', ['rating' => 5])->assertUnprocessable();
        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame(5.0, (float) $worker->reviewsReceived()->avg('rating'));
        $this->assertSame(1, Payment::where('contract_id', $contractId)->count());
        $this->actingAs($other)->postJson('/api/applications/'.$otherApplication->id.'/accept')->assertForbidden();
    }

    public function test_administrator_statistics_reflect_database_records(): void
    {
        $admin = $this->account('admin', 'stats-admin@example.test');
        $client = $this->account('client', 'stats-client@example.test');
        $this->offer($client);
        $this->actingAs($admin)->getJson('/api/admin/stats')->assertOk()->assertJsonPath('data.users', 2)->assertJsonPath('data.clients', 1)->assertJsonPath('data.offers', 1)->assertJsonPath('data.available_offers', 1);
    }

    public function test_admin_suspends_accounts_with_history_and_verifies_workers(): void
    {
        $admin = $this->account('admin', 'moderator@example.test'); $client = $this->account('client', 'moderated-client@example.test'); $worker = $this->worker('moderated-worker@example.test');
        $offer = $this->offer($client);
        $this->actingAs($admin)->patchJson('/api/admin/workers/'.$worker->id.'/verification', ['is_verified' => true])->assertOk()->assertJsonPath('data.is_verified', true);
        $this->actingAs($admin)->deleteJson('/api/admin/users/'.$client->id)->assertOk();
        $this->assertDatabaseHas('users', ['id' => $client->id, 'status' => 'suspended']);
        $this->actingAs($client->fresh())->getJson('/api/dashboard')->assertForbidden();
        $this->assertDatabaseHas('job_offers', ['id' => $offer->id, 'client_id' => $client->id]);
    }

    public function test_category_with_references_is_deactivated_instead_of_deleted(): void
    {
        $admin = $this->account('admin', 'category-admin@example.test'); $client = $this->account('client', 'category-client@example.test'); $this->offer($client);
        $this->actingAs($admin)->deleteJson('/api/admin/categories/'.$this->category->id)->assertOk();
        $this->assertDatabaseHas('categories', ['id' => $this->category->id, 'is_active' => false]);
    }

    public function test_demo_seeder_is_local_only_idempotent_and_preserves_existing_records(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        app(DatabaseSeeder::class)->run();
        $this->assertDatabaseCount('users', 0);

        $this->app->detectEnvironment(fn () => 'local');
        app(DatabaseSeeder::class)->run();
        $userCount = User::count(); $offerCount = JobOffer::count();
        $demoAdmin = User::where('email', 'admin@camaronya.test')->firstOrFail();
        $demoAdmin->forceFill(['status' => 'suspended'])->save();
        $demoOffer = JobOffer::where('title', 'Reparación de fuga en cocina')->firstOrFail();
        $demoOffer->update(['description' => 'Descripción editada desde administración.']);

        app(DatabaseSeeder::class)->run();
        $this->assertSame($userCount, User::count());
        $this->assertSame($offerCount, JobOffer::count());
        $this->assertDatabaseHas('users', ['id' => $demoAdmin->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('job_offers', ['id' => $demoOffer->id, 'description' => 'Descripción editada desde administración.']);
        $this->assertDatabaseCount('contracts', 4);
        $this->assertDatabaseCount('payments', 4);
    }
}
