<?php

declare(strict_types=1);

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class FeedbackController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Feedback::class);

        $feedbacks = Feedback::query()
            ->with(['serviceRequest.customer'])
            ->orderByDesc('id')
            ->get();

        $numericScores = $feedbacks
            ->map(fn (Feedback $feedback): ?float => is_numeric($feedback->score) ? (float) $feedback->score : null)
            ->filter(fn (?float $score): bool => $score !== null);

        return view('operator.feedback.index', [
            'title' => 'Feedback',
            'feedbacks' => $feedbacks,
            'averageScore' => $numericScores->isNotEmpty() ? round((float) $numericScores->avg(), 1) : null,
        ]);
    }

    public function show(Feedback $feedback): View
    {
        $this->authorize('view', $feedback);

        $feedback->load('serviceRequest.customer');

        return view('operator.feedback.show', [
            'title' => 'Feedback',
            'feedback' => $feedback,
        ]);
    }
}
