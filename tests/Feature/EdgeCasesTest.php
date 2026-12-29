<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\Department;
use App\Models\StaffMember;
use App\Models\User;
use App\Models\VisitRequest;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-28 10:00:00');
    }

    private function answers(array $changes = []): array
    {
        return [
            'submission_key' => (string) Str::uuid(), 'service' => 'Physician', 'visit_date' => '2026-12-28',
            'time_slot' => '', 'name' => 'Nakato Ssébunya 王', 'phone' => '0759 130 250', 'notes' => '', ...$changes,
        ];
    }

    #[DataProvider('slotEdges')]
    public function test_a_slot_closes_on_the_hour_it_ends(string $utc, string $slot, int $status): void
    {
        $this->travelTo($utc);

        $this->postJson('/book', $this->answers(['time_slot' => $slot]))->assertStatus($status);
    }

    public static function slotEdges(): array
    {
        return [
            'morning at 11:59' => ['2026-12-28 08:59:59', 'morning', 201],
            'morning at noon' => ['2026-12-28 09:00:00', 'morning', 422],
            'afternoon at 16:59' => ['2026-12-28 13:59:59', 'afternoon', 201],
            'afternoon at 17:00' => ['2026-12-28 14:00:00', 'afternoon', 422],
            'evening at 21:59' => ['2026-12-28 18:59:59', 'evening', 201],
            'evening at 22:00' => ['2026-12-28 19:00:00', 'evening', 422],
            'night at 23:59' => ['2026-12-28 20:59:59', 'night', 201],
        ];
    }

    public function test_the_booking_window_ends_on_the_sixtieth_day(): void
    {
        $this->postJson('/book', $this->answers(['visit_date' => '2027-02-26']))->assertCreated();
        $this->postJson('/book', $this->answers(['visit_date' => '2027-02-27']))->assertJsonValidationErrors('visit_date');
    }

    public function test_a_refused_form_without_scripts_keeps_the_answers_and_the_key(): void
    {
        $answers = $this->answers(['phone' => '123', 'name' => 'Sarah Nakato']);

        $this->from('/book')->post('/book', $answers)->assertRedirect('/book')->assertSessionHasErrors('phone');
        $this->get('/book')->assertSee('value="Sarah Nakato"', false)->assertSee($answers['submission_key']);
        $this->assertDatabaseEmpty('visit_requests');
    }

    public function test_arrays_where_words_are_expected_are_refused(): void
    {
        $this->postJson('/contact', ['submission_key' => (string) Str::uuid(), 'first_name' => ['a'], 'last_name' => ['b'], 'email' => ['c'], 'phone' => ['d'], 'message' => ['e']])
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'phone', 'message']);
        $this->postJson('/newsletter', ['newsletter_email' => ['a@example.test']])->assertJsonValidationErrors('newsletter_email');
    }

    public function test_a_mailer_that_cannot_send_does_not_lose_the_booking(): void
    {
        config(['clinic.notification_email' => 'desk@example.test', 'queue.default' => 'sync', 'mail.default' => 'missing']);

        $this->postJson('/book', $this->answers())->assertCreated();
        $this->assertDatabaseCount('visit_requests', 1);
    }

    public function test_the_website_still_renders_with_everything_hidden_or_gone(): void
    {
        $this->seed(SiteContentSeeder::class);
        Department::query()->update(['is_visible' => false]);
        StaffMember::query()->update(['is_visible' => false]);
        foreach (['/', '/services', '/doctors', '/book', '/contact'] as $path) {
            $this->get($path)->assertOk();
        }
        Department::query()->delete();
        StaffMember::query()->delete();
        foreach (['/', '/services', '/doctors'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_an_account_locked_mid_session_can_change_nothing(): void
    {
        $desk = User::factory()->create();
        $visit = VisitRequest::factory()->create();
        $this->post('/admin/login', ['email' => $desk->email, 'password' => 'password', 'remember' => '1']);
        User::whereKey($desk->id)->update(['is_active' => false]);
        Auth::forgetGuards();

        $this->patchJson("/admin/requests/{$visit->id}/status", ['status' => 'cancelled', 'from' => 'requested'])->assertUnauthorized();
        $this->assertSame(VisitStatus::Requested, $visit->fresh()->status);
        $this->assertGuest();
    }

    public function test_a_demoted_administrator_loses_accounts_on_the_next_click(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
        $this->get('/admin/accounts')->assertOk();
        User::whereKey($admin->id)->update(['role' => 'staff']);
        Auth::forgetGuards();

        $this->get('/admin/accounts')->assertForbidden();
        $this->get('/admin/newsletter.csv')->assertForbidden();
    }

    public function test_a_retention_setting_that_is_not_a_positive_number_deletes_nothing(): void
    {
        $visit = VisitRequest::factory()->create(['visit_date' => '2001-01-01']);
        $visit->forceFill(['status' => VisitStatus::Completed])->save();

        foreach (['abc', '-3', '0', '0.5', ''] as $months) {
            config(['clinic.visit_retention_months' => $months]);
            $this->artisan('model:prune', ['--model' => [VisitRequest::class]]);
            $this->assertModelExists($visit);
        }
    }

    public function test_a_database_failure_does_not_write_patient_details_to_the_log(): void
    {
        $logged = '';
        Event::listen(function (MessageLogged $entry) use (&$logged) {
            $logged .= $entry->message.json_encode($entry->context).($entry->context['exception'] ?? null)?->getMessage();
        });
        Schema::table('visit_requests', fn ($table) => $table->dropColumn('email'));

        $this->postJson('/contact', ['submission_key' => (string) Str::uuid(), 'first_name' => 'Sarah', 'last_name' => 'Nakato', 'email' => 'sarah@example.test', 'phone' => '0759130250', 'message' => 'Hello'])
            ->assertServerError();

        $this->assertStringContainsString('RequestVisit.php', $logged);
        foreach (['256759130250', 'Sarah', 'sarah@example.test'] as $detail) {
            $this->assertStringNotContainsString($detail, $logged);
        }
    }

    public function test_bytes_that_are_not_text_do_not_lose_the_booking(): void
    {
        $this->post('/book', $this->answers(['notes' => "cough \xB1\x31"]), ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame('cough ?1', VisitRequest::sole()->notes);
    }
}
