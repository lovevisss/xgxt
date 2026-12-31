<?php

use Illuminate\Support\Facades\Http;
use App\Models\Student;
use App\Models\StudentDormitory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['cas.enabled' => true]);
    Student::create([
        'xgh' => '00123', 'xm' => '本人', 'dwmc' => '学院', 'dwbm' => '01',
        'bjmc' => '一班', 'xbm' => '2', 'rylx' => '0', 'exclude_reason' => 'internal-only', 'sfzjh' => '123456789012345678',
    ]);
});

it('routes a CAS student to their own dashboard and keeps staff data out of the response', function () {
    Http::fake(['*' => Http::response(<<<'XML'
<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas">
  <cas:authenticationSuccess><cas:user>00123</cas:user></cas:authenticationSuccess>
</cas:serviceResponse>
XML)]);
    $this->get('/auth/cas/callback?ticket=ST-student')->assertRedirect('/');
    expect(auth()->user()->isAdmin())->toBeFalse();
    foreach (['00123', '00999'] as $number) {
        StudentDormitory::create([
            'xh' => $number, 'xm' => '同学', 'xy' => '学院', 'zy' => '专业', 'bj' => '一班',
            'ssh' => '101', 'ch' => '1',
        ]);
    }

    $this->get('/')->assertRedirect(route('students.mine'));
    $response = $this->get('/my/profile?xgh=00999&week=2')->assertOk()
        ->assertDontSee('123456789012345678')->assertDontSee('internal-only')->assertDontSee('00999')->assertDontSee('companionInsights')
        ->assertDontSee('canUpdateFamilies')->assertSee('"selfView":true', false);
    $props = $response->viewData('selfProps');
    expect($props['student']['xgh'])->toBe('00123')
        ->and($props['roommates']->toArray())->toBe([['xm' => '同学', 'xy' => '学院', 'zy' => '专业', 'bj' => '一班']]);
    $this->get('/students/profile/00999')->assertForbidden();
    $this->get('/students/data/00123')->assertForbidden();
    $this->get('/students/dormitories/101')->assertForbidden();
});

it('requires authentication and rejects unlinked accounts', function () {
    $this->get('/my/profile')->assertRedirect();
    $user = User::factory()->create(['cas_username' => 'unknown', 'role' => User::ROLE_STAFF]);
    $this->actingAs($user)->get('/my/profile?xgh=00123')->assertNotFound();
});

it('keeps the staff dashboard and its detailed records available to authorized teachers', function () {
    $user = User::factory()->create(['cas_username' => 'teacher', 'role' => User::ROLE_ADMIN]);
    $this->actingAs($user)->get('/students/profile/00123')->assertOk()
        ->assertSee('"selfView":false', false)->assertSee('companionInsights')
        ->assertSee('internal-only');
});
