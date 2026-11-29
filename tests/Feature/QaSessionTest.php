<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * A password change must end the logins on other devices.
 *
 * Runs on the database session driver, like production. Each "device" is its own cookie jar and every
 * request starts from a clean guard and session store, as a new PHP process would.
 */
class QaSessionTest extends TestCase
{
    use RefreshDatabase;

    private array $devices = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['session.driver' => 'database']);
    }

    private function user(string $role, int $n = 1): User
    {
        return User::create([
            'name' => 'U'.$n, 'phone' => sprintf('017%08d', $n), 'password' => 'password123', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function on(string $device, string $method, string $url, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance('redirect');
        $this->app['cookie']->flushQueuedCookies();

        $this->defaultCookies = [];
        $this->unencryptedCookies = $this->devices[$device] ?? [];

        $response = $this->call($method, $url, $data, $this->prepareCookiesForRequest());

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
                unset($this->devices[$device][$cookie->getName()]);
            } else {
                $this->devices[$device][$cookie->getName()] = $cookie->getValue();
            }
        }

        return $response;
    }

    private function signIn(string $device, User $user, bool $remember = false, string $password = 'password123'): void
    {
        $this->on($device, 'POST', route('login.attempt'), ['login' => $user->phone, 'password' => $password, 'remember' => $remember ? '1' : '0'])
            ->assertSessionHasNoErrors();
        $this->assertSignedIn($device);
    }

    /** The browser was closed or the session timed out: only the "remember me" cookie is left. */
    private function expireSession(string $device): void
    {
        unset($this->devices[$device][config('session.cookie')]);
    }

    private function recaller(): string
    {
        return Auth::guard('web')->getRecallerName();
    }

    private function assertSignedIn(string $device): void
    {
        $this->on($device, 'GET', route('account.index'))->assertOk();
    }

    private function assertSignedOut(string $device): void
    {
        $this->on($device, 'GET', route('account.index'))->assertRedirect(route('login'));
    }

    private function changeOwnPassword(string $device): TestResponse
    {
        return $this->on($device, 'PUT', route('account.password'), [
            'current_password' => 'password123', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHasNoErrors()->assertRedirect(route('account.index'));
    }

    private function staffPayload(User $staff, string $password): array
    {
        return ['name' => $staff->name, 'phone' => $staff->phone, 'role' => $staff->role, 'is_active' => '1', 'password' => $password];
    }

    public function test_own_password_change_signs_out_other_devices_and_keeps_this_one(): void
    {
        $user = $this->user('customer');
        $this->signIn('phone', $user);
        $this->signIn('laptop', $user);

        $this->changeOwnPassword('phone');

        $this->assertSignedIn('phone');
        $this->assertSignedIn('phone');
        $this->assertSignedOut('laptop');
        $this->assertSignedOut('laptop');
        $this->signIn('laptop', $user, password: 'brand-new-pass');
    }

    public function test_own_password_change_ends_other_remember_cookies_and_renews_this_one(): void
    {
        $user = $this->user('customer');
        $this->signIn('phone', $user, remember: true);
        $this->signIn('laptop', $user, remember: true);
        $old = $this->devices['phone'];

        $this->changeOwnPassword('phone');

        $this->expireSession('phone');
        $this->assertSignedIn('phone');

        $this->expireSession('laptop');
        $this->assertSignedOut('laptop');

        // a copy of the cookie taken before the change is dead too
        $this->devices['thief'] = [$this->recaller() => $old[$this->recaller()]];
        $this->assertSignedOut('thief');
    }

    public function test_password_change_does_not_add_a_remember_cookie_where_there_was_none(): void
    {
        $this->signIn('phone', $this->user('customer'));

        $this->changeOwnPassword('phone');

        $this->assertArrayNotHasKey($this->recaller(), $this->devices['phone']);
    }

    public function test_owner_reset_signs_out_every_session_of_the_staff_member(): void
    {
        $owner = $this->user('owner', 1);
        $manager = $this->user('manager', 2);
        $this->signIn('office', $owner);
        $this->signIn('a', $manager);
        $this->signIn('b', $manager, remember: true);

        $this->on('office', 'PUT', route('admin.staff.update', $manager), $this->staffPayload($manager, 'brand-new-pass'))
            ->assertSessionHasNoErrors();

        $this->assertSignedOut('a');
        $this->assertSignedOut('b');
        $this->expireSession('b');
        $this->assertSignedOut('b');
        $this->assertSignedIn('office');
    }

    public function test_owner_changing_own_password_in_staff_form_keeps_only_this_device(): void
    {
        $owner = $this->user('owner');
        $this->signIn('office', $owner, remember: true);
        $this->signIn('home', $owner, remember: true);

        $this->on('office', 'PUT', route('admin.staff.update', $owner), $this->staffPayload($owner, 'brand-new-pass'))
            ->assertSessionHasNoErrors();

        $this->on('office', 'GET', route('admin.staff.index'))->assertOk();
        $this->expireSession('office');
        $this->assertSignedIn('office');

        $this->assertSignedOut('home');
        $this->expireSession('home');
        $this->assertSignedOut('home');
    }

    public function test_editing_staff_without_a_new_password_signs_nobody_out(): void
    {
        $owner = $this->user('owner', 1);
        $manager = $this->user('manager', 2);
        $this->signIn('office', $owner);
        $this->signIn('a', $manager);

        $this->on('office', 'PUT', route('admin.staff.update', $manager), $this->staffPayload($manager, ''))->assertSessionHasNoErrors();
        $this->on('office', 'PUT', route('admin.staff.update', $owner), $this->staffPayload($owner, ''))->assertSessionHasNoErrors();

        $this->assertSignedIn('a');
        $this->assertSignedIn('office');
    }

    /** Sessions open at deploy time: with or without the stored password hash they stay signed in. */
    public function test_sessions_from_before_the_deploy_survive(): void
    {
        $user = $this->user('customer');
        $this->signIn('phone', $user);
        $this->signIn('laptop', $user);

        // one session without the hash, as a login restored from a "remember me" cookie left it
        $row = DB::table('sessions')->where('user_id', $user->id)->first();
        $payload = unserialize(base64_decode($row->payload));
        unset($payload['password_hash_web']);
        DB::table('sessions')->where('id', $row->id)->update(['payload' => base64_encode(serialize($payload))]);

        $this->assertSignedIn('phone');
        $this->assertSignedIn('laptop');

        // and from then on it is protected like any other
        $this->changeOwnPassword('phone');
        $this->assertSignedOut('laptop');
    }

    public function test_stale_session_cannot_act_and_public_pages_send_it_to_login_once(): void
    {
        $user = $this->user('customer');
        $this->signIn('phone', $user);
        $this->signIn('laptop', $user);

        $this->changeOwnPassword('phone');

        $this->on('laptop', 'PUT', route('account.profile'), ['name' => 'দখল', 'phone' => $user->phone])->assertRedirect(route('login'));
        $this->assertSame('U1', $user->fresh()->name);
        $this->on('laptop', 'GET', route('home'))->assertOk();
        $this->on('laptop', 'GET', route('login'))->assertOk();
    }
}
