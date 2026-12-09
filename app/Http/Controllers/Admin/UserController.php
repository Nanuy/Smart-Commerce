<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');

        return view('admin.users', [
            'users' => User::with('store')->withCount('orders')
                ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
                ->orderBy('name')->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'You cannot deactivate your own account.');
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', "{$user->name} is now ".($user->is_active ? 'active' : 'deactivated').'.');
    }
}
