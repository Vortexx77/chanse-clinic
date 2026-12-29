<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\StaffMember;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[DataProvider('pages')]
    public function test_pages_open_with_and_without_content(string $path): void
    {
        $this->get($path)->assertOk();
        $this->seed(SiteContentSeeder::class);
        $this->get($path)->assertOk();
    }

    public static function pages(): array
    {
        $paths = ['/', '/about', '/services', '/doctors', '/contact', '/privacy', '/book', '/robots.txt', '/sitemap.xml', '/up'];

        return array_combine($paths, array_map(fn (string $path) => [$path], $paths));
    }

    public function test_the_quick_form_offers_today_in_kampala(): void
    {
        $this->travelTo('2026-12-28 23:14:00');

        $this->get('/')->assertSee('min="2026-12-29"', false);
    }

    public function test_quick_answers_carry_over_without_scripts(): void
    {
        $service = array_key_last(config('clinic.booking_options'));

        $this->get('/book?'.http_build_query(['service' => $service, 'visit_date' => '2026-12-30', 'time_slot' => 'evening']))
            ->assertSee('value="2026-12-30"', false)
            ->assertSeeInOrder(['value="evening"', 'selected'], false);
        $this->get('/book?service[]=x&visit_date[]=y&time_slot[]=z')->assertOk();
    }

    public function test_pages_carry_no_inline_styles_the_browser_would_refuse(): void
    {
        $this->seed(SiteContentSeeder::class);

        foreach (['/', '/about', '/services', '/doctors', '/contact', '/privacy', '/book', '/admin/login', '/nowhere'] as $path) {
            $this->assertStringNotContainsString(' style="', $this->get($path)->getContent(), $path);
        }
    }

    public function test_old_addresses_redirect(): void
    {
        $this->get('/doctors.html')->assertStatus(301)->assertRedirect('/doctors');
    }

    public function test_unknown_pages_offer_the_phone_number(): void
    {
        $this->get('/nowhere')->assertNotFound()->assertSee('0759 130 250');
    }

    public function test_hidden_content_stays_hidden(): void
    {
        $this->seed(SiteContentSeeder::class);
        StaffMember::where('name', 'Otim Moses')->update(['is_visible' => false]);
        Department::where('slug', 'laboratory')->update(['is_visible' => false]);

        $this->get('/doctors')->assertDontSee('Otim Moses');
        $this->get('/services')->assertDontSee('id="laboratory"', false);
    }

    public function test_seeding_again_keeps_staff_edits(): void
    {
        $this->seed(SiteContentSeeder::class);
        StaffMember::where('name', 'Gloria Nassuna')->update(['name' => 'Gloria Nassuuna']);
        $this->seed(SiteContentSeeder::class);

        $this->assertDatabaseCount('staff_members', 14);
        $this->assertDatabaseHas('staff_members', ['name' => 'Gloria Nassuuna']);
    }

    public function test_security_headers_are_sent(): void
    {
        config(['app.debug' => false]);

        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Request-Id')
            ->assertHeaderContains('Content-Security-Policy', "default-src 'self'");
    }
}
