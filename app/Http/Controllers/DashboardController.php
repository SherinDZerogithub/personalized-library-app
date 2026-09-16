<?php

namespace App\Http\Controllers;
 
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
 
class DashboardController extends Controller
{
    /**
     * Display the user's dashboard with separated book lists.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
 
        // Eager load books for each category with pagination
        $readingBooks = $user->readingBooks()->with('genres')->withCount('owners')
            ->latest('book_user.updated_at')
            ->paginate(12, ['*'], 'reading_page');
 
        $readBooks = $user->readBooks()->with('genres')->withCount('owners')
            ->latest('book_user.finished_at')
            ->paginate(12, ['*'], 'read_page');
 
        $wantToReadBooks = $user->wantToReadBooks()->with('genres')->withCount('owners')
            ->latest('book_user.created_at')
            ->paginate(12, ['*'], 'want_to_read_page');

        $pausedBooks = $user->pausedBooks()->with('genres')->withCount('owners')
            ->latest('book_user.updated_at')
            ->paginate(12, ['*'], 'paused_page');

        $dnfBooks = $user->dnfBooks()->with('genres')->withCount('owners')
            ->latest('book_user.updated_at')
            ->paginate(12, ['*'], 'dnf_page');

        $activeUsers = User::where('id', '!=', $user->id)
            ->whereHas('books', function ($query) {
                $query->wherePivot('last_accessed_at', '>=', now()->subDays(14));
            })
            ->withCount('books')
            ->orderByDesc('books_count')
            ->limit(8)->get();
 
        return view('dashboard', compact('readingBooks', 'readBooks', 'wantToReadBooks', 'pausedBooks', 'dnfBooks', 'user', 'activeUsers'));
    }

    /**
     * Update the user's reading goal.
     */
    public function updateGoal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reading_goal' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        /** @var \App\Models\User $user */
        $user = auth()->user();
        $user->update($data);

        return back()->with('success', 'Your reading goal has been updated!');
    }
}
