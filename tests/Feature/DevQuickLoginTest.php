<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
});

test('quick login is strictly forbidden and hidden outside local environment', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(UserRole::Owner->value);

    // Dalam environment testing (bukan local), route wajib 403 & UI disembunyikan
    $this->post(route('dev.quick-login'), ['role' => UserRole::Owner->value])
        ->assertForbidden();
    $this->assertGuest();

    $this->get('/admin/login')
        ->assertSuccessful()
        ->assertDontSee('Quick login (dev lokal)');

    // Dalam environment production, wajib 403
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn (): string => 'production');
    try {
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('dev.quick-login'), ['role' => UserRole::Owner->value])
            ->assertForbidden();
        $this->assertGuest();
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});

test('quick login authenticates active user per role in local environment and rejects invalid roles', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn (): string => 'local');
    config()->set('app.dev_quick_login', true);

    try {
        $this->withoutMiddleware(PreventRequestForgery::class);
        foreach (UserRole::cases() as $role) {
            Auth::logout();
            $this->flushSession();

            $user = User::factory()->create(['is_active' => true]);
            $user->assignRole($role->value);

            $expectedFirstUser = User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->where('name', $role->value))
                ->orderBy('id')
                ->firstOrFail();

            $expectedRedirect = in_array($role, [UserRole::Collector, UserRole::Technician], true)
                ? route('field.pwa')
                : '/admin';

            $this->post('http://localhost/dev/quick-login', ['role' => $role->value])
                ->assertRedirect($expectedRedirect);

            /** @var User|null $authed */
            $authed = Auth::user();

            expect(Auth::check())->toBeTrue()
                ->and(Auth::id())->toBe($expectedFirstUser->id)
                ->and($authed?->hasRole($role->value))->toBeTrue();
        }

        Auth::logout();
        $this->flushSession();

        // Role tidak valid ditolak
        $this->post('http://localhost/dev/quick-login', ['role' => 'super_hacker'])
            ->assertSessionHasErrors('role');
        $this->assertGuest();

        // Tombol quick login muncul di halaman login lokal
        $this->get('http://localhost/admin/login')
            ->assertSuccessful()
            ->assertSee('Quick login (dev lokal)')
            ->assertSee('Owner')
            ->assertSee('Admin')
            ->assertSee('Kolektor')
            ->assertSee('Teknisi');
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});
