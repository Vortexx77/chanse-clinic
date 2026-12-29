<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MessagesAndNewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function message(array $changes = []): array
    {
        return [
            'submission_key' => (string) Str::uuid(), 'first_name' => 'Sarah', 'last_name' => 'Nakato',
            'email' => 'sarah@example.test', 'phone' => '0759 130 250', 'message' => 'Do you do dental care?', ...$changes,
        ];
    }

    public function test_a_message_joins_the_call_list(): void
    {
        $this->withoutVite();
        $this->post('/contact', $this->message())->assertRedirect('/contact#message');
        $this->get('/contact')->assertSee('<form method="post" action="'.route('messages.store').'" data-sends  hidden', false);

        $message = VisitRequest::sole();
        $this->assertSame(['Sarah Nakato', VisitRequest::MESSAGE, null, 'Do you do dental care?'], [$message->name, $message->service, $message->visit_date, $message->notes]);
    }

    public function test_a_message_needs_a_phone_number_and_words(): void
    {
        $this->postJson('/contact', $this->message(['phone' => 'x', 'message' => ' ', 'first_name' => ['a']]))
            ->assertJsonValidationErrors(['phone', 'message', 'first_name']);
        $this->postJson('/contact', $this->message(['company_website' => 'https://spam.test']))->assertUnprocessable();
        $this->assertDatabaseEmpty('visit_requests');
    }

    public function test_joining_the_newsletter_twice_looks_the_same(): void
    {
        $first = $this->postJson('/newsletter', ['newsletter_email' => 'Sarah@example.test'])->assertCreated();
        $second = $this->postJson('/newsletter', ['newsletter_email' => 'sarah@example.test'])->assertCreated();

        $this->assertSame($first->getContent(), $second->getContent());
        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $this->postJson('/newsletter', ['newsletter_email' => 'nope'])->assertJsonValidationErrors('newsletter_email');
    }

    public function test_only_administrators_download_the_list_and_it_cannot_run_formulas(): void
    {
        NewsletterSubscriber::create(['email' => '=cmd@example.test']);

        $this->actingAs(User::factory()->create())->get('/admin/newsletter.csv')->assertForbidden();
        $csv = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/newsletter.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd@example.test", $csv);
    }
}
