<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    private function pastVisit(VisitStatus $status, int $monthsAgo): VisitRequest
    {
        $visit = VisitRequest::factory()->create(['visit_date' => now()->subMonths($monthsAgo)->toDateString()]);
        $visit->forceFill(['status' => $status])->save();

        return $visit;
    }

    public function test_nothing_is_deleted_unless_a_period_is_set(): void
    {
        $this->pastVisit(VisitStatus::Completed, 60);
        $this->artisan('model:prune', ['--model' => [VisitRequest::class]]);

        $this->assertDatabaseCount('visit_requests', 1);
    }

    public function test_messages_without_a_day_count_from_when_they_were_sent(): void
    {
        config(['clinic.visit_retention_months' => 12]);
        $old = VisitRequest::factory()->create(['visit_date' => null, 'time_slot' => null]);
        $old->forceFill(['status' => VisitStatus::Completed, 'created_at' => now()->subMonths(13)])->save();
        $recent = VisitRequest::factory()->create(['visit_date' => null, 'time_slot' => null]);
        $recent->forceFill(['status' => VisitStatus::Completed])->save();

        $this->artisan('model:prune', ['--model' => [VisitRequest::class]]);

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_only_old_handled_requests_are_deleted(): void
    {
        config(['clinic.visit_retention_months' => 12]);
        $old = $this->pastVisit(VisitStatus::Completed, 13);
        $waiting = $this->pastVisit(VisitStatus::Requested, 13);
        $recent = $this->pastVisit(VisitStatus::Completed, 11);

        $this->artisan('model:prune', ['--model' => [VisitRequest::class]]);

        $this->assertModelMissing($old);
        $this->assertModelExists($waiting);
        $this->assertModelExists($recent);
    }
}
