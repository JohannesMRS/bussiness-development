<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderation: reviews are hidden, never deleted, so the buyer's one review per purchase stays used.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $hiddenOnly = $request->query('filter') === 'hidden';

        return view('admin.reviews.index', [
            'reviews' => Review::with('user', 'product', 'orderItem')
                ->when($hiddenOnly, fn ($query) => $query->whereNotNull('hidden_at'))
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'hiddenOnly' => $hiddenOnly,
        ]);
    }

    public function toggle(Review $review): RedirectResponse
    {
        $review->hidden_at = $review->hidden_at === null ? now() : null;
        $review->save();

        return back()->with('status', $review->hidden_at ? 'Ulasan disembunyikan.' : 'Ulasan ditampilkan lagi.');
    }
}
