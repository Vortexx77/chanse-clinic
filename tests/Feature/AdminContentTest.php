<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\BookingOptions;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('photos');
        $this->seed(SiteContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    /** A real 480 by 520 photo, as this PHP has no image library to make one with. */
    private function photo(string $name = 'photo.webp'): UploadedFile
    {
        return new UploadedFile(public_path('photos/'.basename(StaffMember::first()->photo)), $name, test: true);
    }

    private function person(array $changes = []): array
    {
        return ['name' => 'Dr. New Person', 'job_title' => 'Physician', 'staff_group' => 'doctors', 'is_visible' => '1', ...$changes];
    }

    public function test_every_form_opens(): void
    {
        foreach (['team', 'services'] as $section) {
            $this->get("/admin/{$section}")->assertOk();
            $this->get("/admin/{$section}?arrange=1")->assertOk()->assertSee('earlier');
            $this->get("/admin/{$section}/create")->assertOk();
            $this->get("/admin/{$section}/1/edit")->assertOk();
        }
    }

    public function test_a_new_person_appears_last_on_the_website(): void
    {
        $this->post('/admin/team', [...$this->person(), 'photo' => $this->photo()], ['Accept' => 'application/json'])->assertOk();

        $member = StaffMember::firstWhere('name', 'Dr. New Person');
        Storage::disk('photos')->assertExists($member->photo);
        $this->get('/doctors')->assertSeeInOrder(['Nakibinge', 'Dr. New Person']);
    }

    public function test_uploads_that_are_not_photos_are_refused(): void
    {
        $script = UploadedFile::fake()->createWithContent('photo.php', '<?php echo 1;');
        $disguised = UploadedFile::fake()->createWithContent('photo.jpg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

        foreach ([$script, $disguised] as $file) {
            $this->post('/admin/team', [...$this->person(), 'photo' => $file], ['Accept' => 'application/json'])->assertJsonValidationErrors('photo');
        }
        $this->assertSame([], Storage::disk('photos')->allFiles());
    }

    public function test_a_photo_named_like_a_script_is_refused(): void
    {
        $this->post('/admin/team', [...$this->person(), 'photo' => $this->photo('photo.php')], ['Accept' => 'application/json'])->assertJsonValidationErrors('photo');
    }

    public function test_a_replaced_photo_is_removed_and_the_original_ones_are_kept(): void
    {
        $member = StaffMember::first();
        $photos = [$this->photo(), $this->photo()];
        $replace = fn (UploadedFile $photo) => $this->put("/admin/team/{$member->id}", [...$this->person(), 'version' => $member->fresh()->version(), 'photo' => $photo], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('undo', null);
        Storage::disk('photos')->put($member->photo, 'original');
        $original = $member->photo;
        $replace($photos[0]);
        $first = $member->fresh()->photo;
        Storage::disk('photos')->assertExists([$original, $first]);

        $replace($photos[1]);
        Storage::disk('photos')->assertMissing($first);
    }

    public function test_an_edited_service_can_be_undone(): void
    {
        $service = Department::first();
        $before = $service->only(['name', 'summary', 'offers', 'is_visible']);

        $undo = $this->putJson("/admin/services/{$service->id}", ['version' => $service->version(), 'name' => 'Renamed', 'summary' => 'New words.', 'offers' => ['', 'One', '  '], 'is_visible' => '0'])->assertOk()->json('undo');
        $this->assertSame(['Renamed', ['One'], false], [$service->fresh()->name, $service->fresh()->offers, $service->fresh()->is_visible]);

        $this->postJson($undo['url'], $undo['fields'])->assertOk();
        $this->assertSame($before, $service->fresh()->only(array_keys($before)));
    }

    public function test_a_service_needs_at_least_one_line_and_at_most_eight(): void
    {
        $service = ['name' => 'Dental', 'summary' => 'Teeth.'];

        $this->postJson('/admin/services', [...$service, 'offers' => ['']])->assertJsonValidationErrors('offers');
        $this->postJson('/admin/services', [...$service, 'offers' => array_fill(0, 9, 'x')])->assertJsonValidationErrors('offers');
        $this->postJson('/admin/services', [...$service, 'offers' => 'x'])->assertJsonValidationErrors('offers');
    }

    public function test_two_services_may_share_a_name(): void
    {
        foreach (range(1, 2) as $ignored) {
            $this->postJson('/admin/services', ['name' => 'Dental', 'summary' => 'Teeth.', 'offers' => ['x']])->assertOk();
        }
        $this->assertSame(['dental', 'dental-2'], Department::where('name', 'Dental')->orderBy('id')->pluck('slug')->all());
    }

    public function test_hiding_and_moving_change_the_website(): void
    {
        [$first, $second] = Department::arranged()->take(2)->get()->all();

        $this->patchJson("/admin/services/{$first->id}/position", ['steps' => 1])->assertOk();
        $this->assertSame($second->id, Department::arranged()->first()->id);
        $this->patchJson("/admin/services/{$first->id}/position", ['steps' => 40])->assertUnprocessable();

        $this->patchJson("/admin/services/{$first->id}/visibility", ['on' => '0'])->assertOk();
        $this->get('/services')->assertDontSee('id="'.$first->slug.'"', false);
    }

    public function test_moving_someone_to_another_group_offers_no_undo(): void
    {
        $this->putJson('/admin/team/1', $this->person(['version' => StaffMember::find(1)->version(), 'staff_group' => 'nursing']))->assertOk()->assertJsonPath('undo', null);
        $this->putJson('/admin/team/1', $this->person(['version' => StaffMember::find(1)->version(), 'staff_group' => 'nursing', 'job_title' => 'Midwife']))->assertOk()->assertJsonPath('undo.fields.job_title', 'Physician');
    }

    public function test_only_administrators_delete_content(): void
    {
        $this->deleteJson('/admin/team/1')->assertForbidden();
        $this->deleteJson('/admin/services/1')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->deleteJson('/admin/team/1')->assertOk();
        $this->deleteJson('/admin/services/1')->assertOk();
    }

    public function test_neither_an_old_form_nor_an_undo_overwrites_a_colleague(): void
    {
        $service = Department::first();
        $edit = fn (string $name, string $version) => $this->putJson("/admin/services/{$service->id}", ['version' => $version, 'name' => $name, 'summary' => 'Words.', 'offers' => ['One', 'Two']]);
        $opened = $service->version();
        $undo = $edit('Mine', $opened)->assertOk()->json('undo');

        $edit('Theirs', $opened)->assertJsonValidationErrors('version');
        $edit('Theirs', $service->fresh()->version())->assertOk();
        $this->postJson($undo['url'], $undo['fields'])->assertJsonValidationErrors(['version' => 'Someone else has changed Theirs since.']);
        $this->assertSame('Theirs', $service->fresh()->name);
    }

    public function test_a_deleted_service_can_no_longer_be_booked(): void
    {
        $service = Department::where('booking_option', 'Gynecology')->sole();
        $this->assertContains('Gynecology', BookingOptions::all());

        $this->actingAs(User::factory()->create(['role' => 'admin']))->deleteJson("/admin/services/{$service->id}")->assertOk();
        $this->assertNotContains('Gynecology', BookingOptions::all());
        $this->postJson('/book', ['service' => 'Gynecology'])->assertJsonValidationErrors('service');

        $this->postJson('/admin/services', ['name' => 'Gynecology', 'summary' => 'Back again.', 'offers' => ['x'], 'is_visible' => '1'])->assertOk();
        $this->assertContains('Gynecology', BookingOptions::all());
    }
}
