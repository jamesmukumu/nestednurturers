<?php

use App\Models\Admin;
use Illuminate\Support\Facades\Mail;

test('registration is not publicly accessible', function () {
    $response = $this->get('/register');

    $response->assertRedirect('/login');
});

test('a super admin can register a new admin', function () {
    Mail::fake();
    $actor = Admin::factory()->create(['isAdmin' => true]);

    $response = $this->actingAs($actor, 'admin')->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phonenumber' => '+12025550123',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticatedAs($actor, 'admin');
    $response->assertRedirect(route('admin.verification.notice'));
    expect(Admin::where('email', 'test@example.com')->value('email_verified_at'))->toBeNull();
});
