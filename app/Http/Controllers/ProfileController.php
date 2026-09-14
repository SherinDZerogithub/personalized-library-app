<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the specified user's profile.
     */
    public function show(User $user): View
    {
        $user->loadCount(['followers', 'following']);

        $followers = $user->followers()->withCount('books')->orderBy('name')->get();
        $following = $user->following()->withCount('books')->orderBy('name')->get();
        $viewerFollowingIds = request()->user()->following()->pluck('users.id');

        $readBooks = $user->readBooks()
            ->with('genres')
            ->withCount('owners')
            ->latest('book_user.finished_at')
            ->paginate(12);

        return view('profile.show', compact('user', 'readBooks', 'followers', 'following', 'viewerFollowingIds'));
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'bio' => ['nullable', 'string', 'max:300'],
        ]);
        $user->update($data);

        return redirect()->route('profile.show', $user)->with('success', 'Your profile has been updated.');
    }

    /**
     * Follow the given user.
     */
    public function follow(Request $request, User $user): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_if($currentUser->is($user), 422, 'You cannot follow yourself.');
        $currentUser->following()->syncWithoutDetaching([$user->id]);

        return back()->with('success', 'You are now following ' . $user->name);
    }

    /**
     * Unfollow the given user.
     */
    public function unfollow(Request $request, User $user): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $request->user();
        abort_if($currentUser->is($user), 422, 'You cannot unfollow yourself.');
        $currentUser->following()->detach($user->id);

        return back()->with('success', 'You have unfollowed ' . $user->name);
    }
}
