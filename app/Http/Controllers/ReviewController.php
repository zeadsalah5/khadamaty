<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;

/**
 * استقبال تقييم من زائر (فورم /reviews). بيتحفظ pending دايماً — مابيظهرش غير بعد «اعتماد» من الداشبورد.
 */
class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'rating', 'body', 'phone', 'service', 'area']);

        Review::create($data + [
            'status' => 'pending',
            'ip'     => $request->ip(),
        ]);

        return redirect()->to(route('reviews') . '#write')
            ->with('review_success', 'وصلنا تقييمك، شكراً! هيظهر هنا بعد ما نراجعه.');
    }
}
