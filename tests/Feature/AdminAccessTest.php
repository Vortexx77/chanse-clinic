<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_every_admin_page_needs_a_sign_in(): void
    {
        $visit = VisitRequest::factory()->create();

        foreach (['/admin', '/admin/requests', "/admin/requests/{$visit->id}", '/admin/team', '/admin/services', '/admin/accounts', '/admin/newsletter.csv'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->patchJson("/admin/requests/{$visit->id}/status", ['status' => 'confirmed', 'from' => 'requested'])->assertUnauthorized();
    }

    public function test_staff_sign_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_a_locked_account_cannot_sign_in_and_is_signed_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_guessing_passwords_is_slowed_down(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_accents_do_not_give_a_guesser_more_tries(): void
    {
        foreach (['desk', 'désk', 'DESK', 'dèsk', 'dêsk'] as $spelling) {
            $this->post('/admin/login', ['email' => "{$spelling}@example.test", 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => 'dësk@example.test', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_strangers_cannot_lock_the_owner_out(): void
    {
        $user = User::factory()->create(['email' => 'desk@example.test']);
        $from = fn (int $n) => ['REMOTE_ADDR' => '10.0.'.intdiv($n, 5).'.1'];
        $device = $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->getCookie('known_device');
        $this->post('/admin/logout');

        foreach (range(1, 100) as $n) {
            $this->withServerVariables($from($n))->post('/admin/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9']);
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->withCookie('known_device', $device->getValue())->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_an_address_typed_as_an_email_blocks_nobody(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 40) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.1.'.intdiv($n, 4).'.1'])->post('/admin/login', ['email' => '10.2.2.2', 'password' => 'x']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2'])->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_patient_pages_are_not_kept_by_the_browser(): void
    {
        config(['app.debug' => false]);

        $page = $this->actingAs($this->admin())->get('/admin')->assertOk();
        $page->assertHeaderContains('Cache-Control', 'no-store')->assertHeaderContains('Content-Security-Policy', "script-src 'self' 'nonce-");
        $this->assertStringNotContainsString(' style="', $page->getContent());
    }

    public function test_the_front_desk_has_no_way_into_accounts(): void
    {
        $desk = User::factory()->create();
        $this->actingAs($desk);

        $this->get('/admin')->assertDontSee('/admin/accounts');
        $this->get('/admin/accounts')->assertForbidden();
        $this->postJson('/admin/accounts', ['name' => 'X', 'email' => 'x@example.test', 'password' => 'a long password', 'role' => 'admin'])->assertForbidden();
        $this->putJson("/admin/accounts/{$desk->id}", ['name' => 'X', 'email' => $desk->email, 'role' => 'admin'])->assertForbidden();
        $this->assertFalse($desk->fresh()->isAdmin());
    }

    public function test_administrators_manage_accounts(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/admin/accounts', ['name' => 'Desk', 'email' => 'desk@example.test', 'password' => 'short', 'role' => 'staff'])->assertJsonValidationErrors('password');
        $this->postJson('/admin/accounts', ['name' => 'Desk', 'email' => 'desk@example.test', 'password' => 'a long password', 'role' => 'staff', 'is_active' => '1'])->assertOk();
        $desk = User::firstWhere('email', 'desk@example.test');
        $this->assertTrue(Hash::check('a long password', $desk->password));

        $this->putJson("/admin/accounts/{$desk->id}", ['name' => 'Front', 'email' => $desk->email, 'password' => '', 'role' => 'staff', 'is_active' => '1'])->assertOk();
        $this->assertTrue(Hash::check('a long password', $desk->fresh()->password));

        $this->patchJson("/admin/accounts/{$desk->id}/access", ['on' => '0'])->assertOk()->assertJsonPath('undo.fields.on', true);
        $this->assertFalse($desk->fresh()->is_active);
        $this->deleteJson("/admin/accounts/{$desk->id}")->assertOk();
        $this->assertModelMissing($desk);
    }

    public function test_administrators_cannot_shut_themselves_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->patchJson("/admin/accounts/{$admin->id}/access", ['on' => '0'])->assertUnprocessable();
        $this->deleteJson("/admin/accounts/{$admin->id}")->assertForbidden();
        $this->putJson("/admin/accounts/{$admin->id}", ['name' => 'Me', 'email' => $admin->email, 'role' => 'staff'])->assertOk();

        $admin->refresh();
        $this->assertTrue($admin->isAdmin() && $admin->is_active);
    }

    public function test_changing_your_own_password_keeps_you_signed_in_and_ends_other_sessions(): void
    {
        $admin = $this->admin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
        $this->get('/admin')->assertOk();

        $this->putJson("/admin/accounts/{$admin->id}", ['name' => 'Me', 'email' => $admin->email, 'password' => 'a brand new password'])->assertOk();
        $this->get('/admin')->assertOk();

        User::whereKey($admin->id)->update(['password' => Hash::make('changed somewhere else')]);
        Auth::forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_an_administrator_demoted_a_moment_ago_cannot_demote_the_other(): void
    {
        [$first, $second] = [$this->admin(), $this->admin()];
        $this->actingAs($first);
        User::whereKey($first->id)->update(['role' => 'staff']);

        $this->patchJson("/admin/accounts/{$second->id}/access", ['on' => '0'])->assertForbidden();
        $this->deleteJson("/admin/accounts/{$second->id}")->assertForbidden();
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_only_people_who_did_not_ask_to_stay_signed_in_are_signed_out_when_idle(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertSee('data-idle="120"', false);
        $this->withCookie(auth()->guard()->getRecallerName(), 'x')->get('/admin')->assertDontSee('data-idle', false);
    }

    public function test_a_left_over_stay_signed_in_cookie_does_not_switch_off_the_idle_limit(): void
    {
        $admin = $this->admin();
        $cookie = auth()->guard()->getRecallerName();

        $this->withCookie($cookie, 'old')->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin')->assertCookieExpired($cookie);
        auth()->logout();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password', 'remember' => '1'])->assertCookieNotExpired($cookie);
    }
}
