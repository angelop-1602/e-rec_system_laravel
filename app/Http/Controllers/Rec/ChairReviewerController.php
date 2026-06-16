<?php

namespace App\Http\Controllers\Rec;

use App\AppRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreReviewerRequest;
use App\Http\Requests\Rec\UpdateReviewerRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairReviewerController extends Controller
{
    public function index(): InertiaResponse
    {
        $reviewers = User::query()
            ->whereHas('roles', fn (Builder $query) => $query->where('role', AppRole::Reviewer->value))
            ->with('roles')
            ->withCount('reviewAssignments')
            ->orderBy('name')
            ->get();

        return Inertia::render('rec/chair/reviewers/index', [
            'reviewers' => $reviewers->map(fn (User $reviewer): array => $this->reviewerPayload($reviewer))->values(),
        ]);
    }

    public function store(StoreReviewerRequest $request): RedirectResponse
    {
        $reviewer = User::query()->create($request->safe()->only([
            'name',
            'email',
            'password',
        ]));

        $reviewer->assignRole(AppRole::Reviewer);

        return to_route('rec.chair.reviewers.index')
            ->with('success', 'Reviewer account created.');
    }

    public function edit(User $reviewer): InertiaResponse
    {
        abort_unless($reviewer->hasRole(AppRole::Reviewer), 404);

        $reviewer->load('roles')->loadCount('reviewAssignments');

        return Inertia::render('rec/chair/reviewers/edit', [
            'reviewer' => $this->reviewerPayload($reviewer),
        ]);
    }

    public function update(UpdateReviewerRequest $request, User $reviewer): RedirectResponse
    {
        abort_unless($reviewer->hasRole(AppRole::Reviewer), 404);

        $validated = $request->safe()->only([
            'name',
            'email',
            'password',
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $reviewer->update($validated);
        $reviewer->assignRole(AppRole::Reviewer);

        return to_route('rec.chair.reviewers.index')
            ->with('success', 'Reviewer account updated.');
    }

    public function destroy(User $reviewer): RedirectResponse
    {
        abort_unless($reviewer->hasRole(AppRole::Reviewer), 404);

        if ($reviewer->reviewAssignments()->exists()) {
            return back()->with('error', 'Reviewer cannot be removed because review assignments are already linked to this account.');
        }

        $reviewer->roles()->where('role', AppRole::Reviewer->value)->delete();

        if (! $reviewer->roles()->exists()) {
            $reviewer->delete();
        }

        return to_route('rec.chair.reviewers.index')
            ->with('success', 'Reviewer removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function reviewerPayload(User $reviewer): array
    {
        return [
            'id' => $reviewer->id,
            'name' => $reviewer->name,
            'email' => $reviewer->email,
            'roles' => $reviewer->roles->map(fn ($role): string => $role->role instanceof AppRole ? $role->role->value : $role->role)->values(),
            'assignmentCount' => $reviewer->review_assignments_count ?? $reviewer->reviewAssignments()->count(),
            'createdAt' => $reviewer->created_at?->toISOString(),
            'updatedAt' => $reviewer->updated_at?->toISOString(),
        ];
    }
}
