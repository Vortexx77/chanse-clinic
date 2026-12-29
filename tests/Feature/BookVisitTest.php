<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\VisitRequest;
use App\Notifications\VisitRequested;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class BookVisitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 1 pm on Monday 28 December in Kampala.
        $this->travelTo('2026-12-28 10:00:00');
        Notification::fake();
    }

    private function visit(array $changes = []): array
    {
        return [
            'submission_key' => (string) Str::uuid(), 'service' => array_key_first(config('clinic.booking_options')),
            'visit_date' => '2026-12-30', 'time_slot' => 'morning', 'name' => 'Sarah Nakato',
            'phone' => '0759 130 250', 'notes' => 'Allergic to penicillin', ...$changes,
        ];
    }

    public function test_a_patient_can_request_a_visit(): void
    {
        config(['clinic.notification_email' => 'desk@example.test']);

        $this->post('/book', $this->visit())->assertRedirect('/book/received');
        $this->get('/book/received')->assertOk()->assertSee('0759 130 250');

        $this->assertSame('+256759130250', VisitRequest::sole()->phone);
        Notification::assertSentOnDemandTimes(VisitRequested::class, 1);
    }

    public function test_the_booking_script_gets_a_json_answer(): void
    {
        $this->postJson('/book', $this->visit())->assertCreated();
    }

    public function test_sending_twice_creates_one_request(): void
    {
        config(['clinic.notification_email' => 'desk@example.test']);
        $visit = $this->visit();

        $this->postJson('/book', $visit)->assertCreated();
        $this->postJson('/book', $visit)->assertCreated();

        $this->assertDatabaseCount('visit_requests', 1);
        Notification::assertSentOnDemandTimes(VisitRequested::class, 1);
    }

    public function test_going_back_to_correct_an_answer_is_not_lost(): void
    {
        $visit = $this->visit();

        $this->postJson('/book', $visit)->assertCreated();
        $this->postJson('/book', [...$visit, 'phone' => '0703 768 955'])->assertCreated();
        $this->postJson('/book', [...$visit, 'phone' => '0703 768 955'])->assertCreated();

        $this->assertSame(['+256759130250', '+256703768955'], VisitRequest::orderBy('id')->pluck('phone')->all());
    }

    public function test_notes_are_encrypted_in_the_database(): void
    {
        $this->postJson('/book', $this->visit());

        $this->assertStringNotContainsString('penicillin', DB::table('visit_requests')->value('notes'));
        $this->assertSame('Allergic to penicillin', VisitRequest::sole()->notes);
    }

    public function test_a_failed_alert_does_not_lose_the_booking(): void
    {
        config(['clinic.notification_email' => 'desk@example.test']);
        Notification::shouldReceive('route')->andThrow(new RuntimeException('Queue is down'));

        $this->postJson('/book', $this->visit())->assertCreated();
        $this->assertDatabaseCount('visit_requests', 1);
    }

    public function test_the_alert_carries_no_patient_details(): void
    {
        $visit = VisitRequest::factory()->create(['name' => 'Sarah Nakato', 'notes' => 'penicillin']);
        $mail = (new VisitRequested($visit->id))->toMail(new \stdClass)->render();

        $this->assertStringNotContainsString('Sarah', $mail);
        $this->assertStringNotContainsString('penicillin', $mail);
        $this->assertStringNotContainsString($visit->phone, $mail);
    }

    #[DataProvider('invalidAnswers')]
    public function test_it_rejects_bad_answers(string $field, mixed $answer): void
    {
        $this->postJson('/book', $this->visit([$field => $answer]))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseEmpty('visit_requests');
    }

    public static function invalidAnswers(): array
    {
        return [
            'unknown service' => ['service', 'Teleportation'],
            'service as array' => ['service', ['Physician']],
            'yesterday' => ['visit_date', '2026-12-27'],
            'beyond the booking window' => ['visit_date', '2027-02-27'],
            'date as array' => ['visit_date', ['2026-12-30']],
            'unknown slot' => ['time_slot', 'dawn'],
            'blank name' => ['name', '   '],
            'name without letters' => ['name', '..'],
            'endless name' => ['name', str_repeat('a', 121)],
            'bad phone' => ['phone', '12'],
            'phone as array' => ['phone', ['0759130250']],
            'long note' => ['notes', str_repeat('a', 501)],
            'missing key' => ['submission_key', null],
            'bot trap' => ['company_website', 'https://spam.test'],
        ];
    }

    public function test_todays_finished_times_are_closed(): void
    {
        $this->postJson('/book', $this->visit(['visit_date' => '2026-12-28', 'time_slot' => 'morning']))->assertJsonValidationErrors('time_slot');
        $this->postJson('/book', $this->visit(['visit_date' => '2026-12-28', 'time_slot' => 'afternoon']))->assertCreated();
    }

    public function test_the_time_of_day_can_be_left_open(): void
    {
        $this->postJson('/book', $this->visit(['time_slot' => '']))->assertCreated();

        $this->assertNull(VisitRequest::sole()->time_slot);
    }

    public function test_a_service_staff_add_can_be_booked_until_they_hide_it(): void
    {
        $dental = Department::create(['slug' => 'dental', 'name' => 'Dental care', 'summary' => 'Teeth.', 'offers' => ['Check-ups'], 'position' => 0]);
        $this->postJson('/book', $this->visit(['service' => 'Dental care']))->assertCreated();

        $dental->update(['is_visible' => false]);
        $this->postJson('/book', $this->visit(['service' => 'Dental care']))->assertJsonValidationErrors('service');
    }

    public function test_hiding_a_standard_service_closes_its_booking(): void
    {
        $this->seed(SiteContentSeeder::class);
        Department::where('booking_option', 'Gynecology')->update(['is_visible' => false]);

        $this->postJson('/book', $this->visit(['service' => 'Gynecology']))->assertJsonValidationErrors('service');
        $this->postJson('/book', $this->visit(['service' => 'Physician']))->assertCreated();
    }

    public function test_the_confirmation_forgets_the_phone_number(): void
    {
        $this->post('/book', $this->visit());
        $this->travel(11)->minutes();

        $this->get('/book/received')->assertRedirect('/book');
    }

    public function test_the_calendar_follows_kampala_not_utc(): void
    {
        $this->travelTo('2026-12-28 21:30:00');

        $this->postJson('/book', $this->visit(['visit_date' => '2026-12-28', 'time_slot' => 'night']))->assertJsonValidationErrors('visit_date');
        $this->postJson('/book', $this->visit(['visit_date' => '2026-12-29', 'time_slot' => 'night']))->assertCreated();
    }

    public function test_repeated_requests_from_one_phone_are_limited(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/book', $this->visit())->assertCreated();
        }

        $this->postJson('/book', $this->visit(['phone' => '+256759130250']))->assertTooManyRequests();
        $this->postJson('/book', $this->visit(['phone' => '0703768955']))->assertCreated();
    }

    public function test_one_ipv6_network_counts_as_one_visitor(): void
    {
        foreach (range(1, 20) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:1:1::{$n}"])->postJson('/book', $this->visit(['phone' => '07591302'.($n + 10)]))->assertCreated();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:1:ffff::1'])->postJson('/book', $this->visit(['phone' => '0759130299']))->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::1'])->postJson('/book', $this->visit(['phone' => '0759130299']))->assertCreated();
    }

    public function test_refused_answers_do_not_use_up_the_day(): void
    {
        foreach (range(1, 6) as $minute) {
            foreach (range(1, 18) as $n) {
                $this->postJson('/book', $this->visit(['phone' => '0759'.sprintf('%06d', $minute * 100 + $n), 'service' => 'nothing']))->assertUnprocessable();
            }
            $this->travel(61)->seconds();
        }
        $this->postJson('/book', $this->visit())->assertCreated();
    }

    public function test_a_rush_of_requests_sends_two_alerts_not_dozens(): void
    {
        config(['clinic.notification_email' => 'desk@example.test']);
        foreach (range(1, 5) as $n) {
            $this->postJson('/book', $this->visit(['name' => "Patient {$n} A"]))->assertCreated();
        }

        Notification::assertSentOnDemandTimes(VisitRequested::class, 2);
        $this->travel(6)->minutes();
        $this->postJson('/book', $this->visit())->assertCreated();
        Notification::assertSentOnDemandTimes(VisitRequested::class, 3);
    }

    public function test_the_confirmation_needs_a_request(): void
    {
        $this->get('/book/received')->assertRedirect('/book');
    }
}
