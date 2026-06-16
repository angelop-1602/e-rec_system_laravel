<?php

use App\AppRole;
use App\Models\ReviewAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('chair can create update and remove unused reviewer accounts', function () {
    $chair = reviewerManagementUser(AppRole::Chair);

    $this->actingAs($chair)
        ->get(route('rec.chair.reviewers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/reviewers/index')
            ->has('reviewers', 0));

    $this->actingAs($chair)
        ->post(route('rec.chair.reviewers.store'), [
            'name' => 'REC Reviewer One',
            'email' => 'reviewer.one@spup.edu.ph',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertRedirect(route('rec.chair.reviewers.index'));

    $reviewer = User::query()->where('email', 'reviewer.one@spup.edu.ph')->firstOrFail();

    expect($reviewer->hasRole(AppRole::Reviewer))->toBeTrue()
        ->and(Hash::check('12345678', $reviewer->password))->toBeTrue();

    $this->actingAs($chair)
        ->get(route('rec.chair.reviewers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/reviewers/index')
            ->has('reviewers', 1)
            ->where('reviewers.0.id', $reviewer->id)
            ->where('reviewers.0.assignmentCount', 0));

    $this->actingAs($chair)
        ->get(route('rec.chair.reviewers.edit', $reviewer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/reviewers/edit')
            ->where('reviewer.id', $reviewer->id));

    $this->actingAs($chair)
        ->patch(route('rec.chair.reviewers.update', $reviewer), [
            'name' => 'REC Reviewer Updated',
            'email' => 'reviewer.updated@spup.edu.ph',
            'password' => '87654321',
            'password_confirmation' => '87654321',
        ])->assertRedirect(route('rec.chair.reviewers.index'));

    $reviewer->refresh();

    expect($reviewer->name)->toBe('REC Reviewer Updated')
        ->and($reviewer->email)->toBe('reviewer.updated@spup.edu.ph')
        ->and($reviewer->hasRole(AppRole::Reviewer))->toBeTrue()
        ->and(Hash::check('87654321', $reviewer->password))->toBeTrue();

    $this->actingAs($chair)
        ->delete(route('rec.chair.reviewers.destroy', $reviewer))
        ->assertRedirect(route('rec.chair.reviewers.index'));

    $this->assertModelMissing($reviewer);
});

test('reviewer create page is not exposed because adding happens in the reviewers dialog', function () {
    $chair = reviewerManagementUser(AppRole::Chair);

    $this->actingAs($chair)
        ->get('/chair/rec/reviewers/create')
        ->assertNotFound();
});

test('chair cannot remove reviewers with existing assignments', function () {
    $chair = reviewerManagementUser(AppRole::Chair);
    $reviewer = reviewerManagementUser(AppRole::Reviewer);

    ReviewAssignment::factory()->create([
        'reviewer_id' => $reviewer->id,
        'assigned_by' => $chair->id,
    ]);

    $this->actingAs($chair)
        ->from(route('rec.chair.reviewers.index'))
        ->delete(route('rec.chair.reviewers.destroy', $reviewer))
        ->assertRedirect(route('rec.chair.reviewers.index'))
        ->assertSessionHas('error');

    $this->assertModelExists($reviewer);
    expect($reviewer->refresh()->hasRole(AppRole::Reviewer))->toBeTrue();
});

test('removing a reviewer with other roles keeps the account and removes only reviewer access', function () {
    $chair = reviewerManagementUser(AppRole::Chair);
    $reviewer = reviewerManagementUser(AppRole::Reviewer);
    $reviewer->assignRole(AppRole::Admin);

    $this->actingAs($chair)
        ->delete(route('rec.chair.reviewers.destroy', $reviewer))
        ->assertRedirect(route('rec.chair.reviewers.index'));

    $this->assertModelExists($reviewer);

    $reviewer->refresh()->load('roles');

    expect($reviewer->hasRole(AppRole::Reviewer))->toBeFalse()
        ->and($reviewer->hasRole(AppRole::Admin))->toBeTrue();
});

test('reviewers cannot access chair reviewer management', function () {
    $reviewer = reviewerManagementUser(AppRole::Reviewer);

    $this->actingAs($reviewer)
        ->get(route('rec.chair.reviewers.index'))
        ->assertForbidden();
});

function reviewerManagementUser(AppRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}
