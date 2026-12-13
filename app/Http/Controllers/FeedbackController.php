<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\VersionCatalog;
use App\Domain\Feedback\FeedbackService;
use App\Http\Requests\StoreFeedbackRequest;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class FeedbackController extends Controller
{
    /**
     * Where a guest's flag button points: `auth` and `verified` run first, then
     * the user is sent back to the page they were reading (HLD 4.8).
     */
    public function create(Request $request): RedirectResponse
    {
        Gate::authorize('create', Feedback::class);

        $from = $request->query('from');
        // Only paths of this app; "//host" and "/\host" leave it.
        $local = is_string($from) && preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1F]*$#', $from) === 1;

        return redirect($local ? $from : '/');
    }

    public function store(StoreFeedbackRequest $request, FeedbackService $feedback, VersionCatalog $versions): RedirectResponse
    {
        /** @var array{target_type: string, target_code: string, type: string, comment: string, context?: array<string, mixed>} $input */
        $input = $request->validated();

        $feedback->submit($request->user(), $request->gameVersion($versions), $request->targetName(), $input);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you for your feedback.')]);

        return back();
    }
}
