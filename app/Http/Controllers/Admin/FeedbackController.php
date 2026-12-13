<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Catalog\VersionCatalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateFeedbackRequest;
use App\Models\Feedback;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function index(Request $request, VersionCatalog $versions): Response
    {
        Gate::authorize('viewAny', Feedback::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Feedback::STATUSES)],
            'type' => ['nullable', Rule::in(Feedback::TYPES)],
            'target_type' => ['nullable', Rule::in(Feedback::TARGET_TYPES)],
            'version' => ['nullable', Rule::in($versions->codes())],
        ]);

        $feedback = Feedback::query()
            ->with(['user:id,name,email', 'gameVersion:id,label'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['target_type'] ?? null, fn (Builder $query, string $target) => $query->where('target_type', $target))
            ->when($filters['version'] ?? null, fn (Builder $query, string $code) => $query->where('game_version_id', $versions->find($code)?->id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Feedback $row): array => [
                'id' => $row->id,
                'status' => $row->status,
                'type' => $row->type,
                'targetType' => $row->target_type,
                'targetCode' => $row->target_code,
                'targetName' => $row->context['target_name'] ?? null,
                'version' => $row->gameVersion?->label,
                'comment' => $row->comment,
                'context' => $row->context,
                'adminNote' => $row->admin_note,
                'user' => $row->user === null ? null : ['name' => $row->user->name, 'email' => $row->user->email],
                'createdAt' => $row->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/Feedback', [
            'feedback' => $feedback,
            'filters' => (object) $filters,
            'options' => [
                'status' => Feedback::STATUSES,
                'type' => Feedback::TYPES,
                'target_type' => Feedback::TARGET_TYPES,
                'version' => $versions->codes(),
            ],
        ]);
    }

    public function update(UpdateFeedbackRequest $request, Feedback $feedback): RedirectResponse
    {
        $feedback->forceFill($request->validated())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Feedback updated.')]);

        return back();
    }
}
