<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminRequestsTest extends TestCase
{
    use RefreshDatabase;

    private User $desk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-28 10:00:00');
        $this->actingAs($this->desk = User::factory()->create(['name' => 'Front desk']));
    }

    /** What the buttons on a drawn page send. */
    private function move(VisitRequest $seen, string $status): TestResponse
    {
        return $this->patchJson("/admin/requests/{$seen->id}/status", [
            'status' => $status, 'from' => $seen->status->value, 'from_date' => $seen->visit_date?->toDateString(), 'from_slot' => $seen->time_slot?->value,
        ]);
    }

    private function visit(array $details = [], VisitStatus $status = VisitStatus::Requested): VisitRequest
    {
        $visit = VisitRequest::factory()->create($details);
        $visit->forceFill(['status' => $status])->save();

        return $visit;
    }

    public function test_the_longest_wait_is_called_first_with_real_phone_links(): void
    {
        $this->visit(['name' => 'Second Patient']);
        $first = $this->visit(['name' => 'First <b>Patient', 'phone' => '+256759130250', 'notes' => '<script>alert(1)</script>']);
        $first->forceFill(['created_at' => now()->subHour()])->save();

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['First &lt;b&gt;Patient', 'href="tel:+256759130250"', 'https://wa.me/256759130250', 'Second Patient'], false)
            ->assertDontSee('<script>alert', false);
    }

    public function test_today_shows_the_agreed_visits_of_the_chosen_day(): void
    {
        $this->visit(['name' => 'Agreed Today', 'visit_date' => '2026-12-28', 'time_slot' => null], VisitStatus::Confirmed);
        $this->visit(['name' => 'Agreed Later', 'visit_date' => '2026-12-31'], VisitStatus::Confirmed);

        $this->get('/admin')->assertSee('Agreed Today')->assertSee('Any time')->assertDontSee('Agreed Later');
        $this->get('/admin?day=2026-12-31')->assertSee('Agreed Later')->assertDontSee('Agreed Today');
        $this->get('/admin?day[]=x')->assertOk();
    }

    public function test_confirming_can_be_undone(): void
    {
        $visit = $this->visit(['name' => 'Sarah Nakato']);

        $undo = $this->move($visit, 'confirmed')
            ->assertOk()->assertJsonPath('message', 'Sarah Nakato is confirmed.')->json('undo');
        $this->assertSame($this->desk->id, $visit->fresh()->handled_by);

        $this->postJson($undo['url'], $undo['fields'])->assertOk();
        $this->assertSame([VisitStatus::Requested, null], [$visit->fresh()->status, $visit->fresh()->handled_by]);
    }

    public function test_two_people_cannot_overwrite_each_other(): void
    {
        $visit = $this->visit(['name' => 'Sarah']);
        $seen = $visit->fresh();
        $visit->moveTo(VisitStatus::Cancelled, $this->desk);

        $this->move($seen, 'confirmed')
            ->assertJsonValidationErrors(['status' => 'Sarah was already changed to “Cancelled” by Front desk.']);
        $this->assertSame(VisitStatus::Cancelled, $visit->fresh()->status);
    }

    public function test_a_message_needs_a_day_before_it_becomes_a_visit(): void
    {
        $visit = $this->visit(['visit_date' => null, 'time_slot' => null]);
        $confirm = fn () => $this->move($visit->fresh(), 'confirmed');

        $this->get("/admin/requests/{$visit->id}")->assertSee('Choose a day')->assertDontSee('Confirm visit');
        $confirm()->assertJsonValidationErrors('status');
        $this->patchJson("/admin/requests/{$visit->id}/schedule", ['from_date' => '', 'from_slot' => '', 'visit_date' => '2026-12-29', 'time_slot' => ''])->assertOk()->assertJsonPath('message', 'Saved: tomorrow, any time.');
        $confirm()->assertOk();
    }

    public function test_only_offered_days_can_be_agreed_and_only_while_open(): void
    {
        $visit = $this->visit(['visit_date' => '2026-12-20']);
        $from = ['from_date' => '2026-12-20', 'from_slot' => 'morning'];

        $this->patchJson("/admin/requests/{$visit->id}/schedule", [...$from, 'visit_date' => '2026-12-21'])->assertUnprocessable();
        $this->patchJson("/admin/requests/{$visit->id}/schedule", [...$from, 'visit_date' => '2026-12-20', 'time_slot' => 'night'])->assertOk();

        $visit->moveTo(VisitStatus::Completed, $this->desk);
        $this->patchJson("/admin/requests/{$visit->id}/schedule", ['from_date' => '2026-12-20', 'from_slot' => 'night', 'visit_date' => '2026-12-30'])->assertUnprocessable();
    }

    public function test_a_colleagues_new_day_is_not_overwritten(): void
    {
        $visit = $this->visit(['name' => 'Sarah Nakato', 'visit_date' => '2026-12-29', 'time_slot' => 'morning']);
        $opened = ['from_date' => '2026-12-29', 'from_slot' => 'morning'];
        $this->patchJson("/admin/requests/{$visit->id}/schedule", [...$opened, 'visit_date' => '2026-12-31', 'time_slot' => 'morning'])->assertOk();

        $this->patchJson("/admin/requests/{$visit->id}/schedule", [...$opened, 'visit_date' => '2026-12-29', 'time_slot' => 'evening'])
            ->assertJsonValidationErrors(['visit_date' => 'Someone else just changed Sarah Nakato’s visit to Thu 31 Dec, morning.']);
        $this->assertSame('2026-12-31', $visit->fresh()->visit_date->toDateString());
    }

    public function test_a_day_that_has_passed_cannot_be_confirmed(): void
    {
        $visit = $this->visit(['visit_date' => '2026-12-27']);

        $this->get('/admin')->assertSee('Choose a new day')->assertDontSee('Confirm visit');
        $this->get("/admin/requests/{$visit->id}")->assertSee('has passed')->assertDontSee('Confirm visit');
        $this->move($visit, 'confirmed')->assertJsonValidationErrors('status');
    }

    public function test_the_night_shift_keeps_its_list_until_six(): void
    {
        $this->visit(['name' => 'Night Patient', 'visit_date' => '2026-12-28', 'time_slot' => 'night'], VisitStatus::Confirmed);

        // 1 am, then 6:30 am, on the 29th in Kampala.
        $this->travelTo('2026-12-28 22:00:00');
        $this->get('/admin')->assertSee('Night Patient')->assertSee('Mark Night Patient completed');
        $this->travelTo('2026-12-29 03:30:00');
        $this->get('/admin')->assertDontSee('Night Patient');
    }

    public function test_search_finds_names_and_every_way_of_writing_a_number(): void
    {
        $this->visit(['name' => 'Sarah Nakato', 'phone' => '+256759130250']);
        $this->visit(['name' => 'Peter Okello', 'phone' => '+256701222333']);

        foreach (['nakato', '0759 130', '+256 759', '759130250'] as $typed) {
            $this->get('/admin/requests?'.http_build_query(['find' => $typed]))->assertSee('Sarah Nakato')->assertDontSee('Peter Okello');
        }
        $this->get('/admin/requests?find=%25')->assertSee('No one by that name or number');
    }

    public function test_filters_and_pages(): void
    {
        $this->visit(['name' => 'Past Patient', 'visit_date' => '2026-12-01'], VisitStatus::Completed);
        VisitRequest::factory()->count(16)->create();

        $this->get('/admin/requests')->assertSee('1 to 15 of 16 requests')->assertDontSee('Past Patient');
        $this->get('/admin/requests?page=9')->assertSee('16 to 16 of 16 requests')->assertDontSee('Everyone has been called');
        $this->get('/admin/requests?status=completed')->assertSee('Past Patient')->assertSee('1 to 1 of 1 request');
        $this->get('/admin/requests?status=all&when=past')->assertSee('Past Patient')->assertSee('1 to 1 of 1 request');
        $this->get('/admin/requests?status[]=x&find[]=y&when[]=z&page=nine')->assertOk();
    }

    public function test_the_drawer_is_the_page_without_its_frame(): void
    {
        $visit = $this->visit();

        $this->get("/admin/requests/{$visit->id}")->assertSee('<!doctype html>', false);
        $this->get("/admin/requests/{$visit->id}", ['X-Drawer' => '1'])->assertDontSee('<!doctype html>', false)->assertSee('drawer-title');
        $this->get('/admin/requests/999999', ['X-Drawer' => '1'])->assertNotFound();
    }

    public function test_only_administrators_delete_patients(): void
    {
        $visit = $this->visit();

        $this->get("/admin/requests/{$visit->id}")->assertDontSee('Delete this request');
        $this->deleteJson("/admin/requests/{$visit->id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->deleteJson("/admin/requests/{$visit->id}")->assertOk();
        $this->assertModelMissing($visit);
    }

    public function test_confirming_from_a_stale_screen_does_not_accept_a_colleagues_new_day(): void
    {
        $visit = $this->visit(['name' => 'Sarah Nakato', 'visit_date' => '2026-12-29', 'time_slot' => 'morning']);
        $this->patchJson("/admin/requests/{$visit->id}/schedule", ['from_date' => '2026-12-29', 'from_slot' => 'morning', 'visit_date' => '2027-01-05', 'time_slot' => 'evening'])->assertOk();

        $this->move($visit, 'confirmed')->assertJsonValidationErrors(['status' => 'Someone else just changed Sarah Nakato’s visit to Tue 5 Jan, evening.']);
        $this->patchJson("/admin/requests/{$visit->id}/status", ['status' => 'confirmed', 'from' => 'requested'])->assertUnprocessable();
        $this->assertSame(VisitStatus::Requested, $visit->fresh()->status);
    }

    public function test_the_night_shift_can_agree_a_visit_for_the_night_it_is_working(): void
    {
        $this->travelTo('2026-12-28 22:00:00');
        $visit = $this->visit(['visit_date' => null, 'time_slot' => null]);

        $this->patchJson("/admin/requests/{$visit->id}/schedule", ['from_date' => '', 'from_slot' => '', 'visit_date' => '2026-12-28', 'time_slot' => 'night'])->assertOk();
    }

    public function test_call_again_can_be_undone_after_the_day_has_passed(): void
    {
        $visit = $this->visit(['visit_date' => '2026-12-20'], VisitStatus::Confirmed);

        $undo = $this->move($visit, 'requested')->assertOk()->json('undo');

        $this->postJson($undo['url'], $undo['fields'])->assertOk();
        $this->assertSame(VisitStatus::Confirmed, $visit->fresh()->status);
    }
}
