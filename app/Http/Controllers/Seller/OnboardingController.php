<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OnboardingController extends Controller
{
    public function create(Request $request)
    {
        if ($request->user()->store) {
            return redirect()->route('seller.status');
        }

        return view('seller.onboarding', ['provinces' => provinces()]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->store, 403);

        $data = $request->validate([
            'name' => 'required|string|max:80|unique:stores,name',
            'province' => 'required|string|max:80',
            'city' => 'required|string|max:80',
            'bio' => 'required|string|min:30|max:600',
            'phone' => ['required', 'regex:/^(\+62|0)8[0-9]{7,12}$/'],
            'confirm_local' => 'accepted',
        ], [
            'bio.min' => 'Tell buyers a little more (at least 30 characters): what you make and where.',
            'confirm_local.accepted' => 'Please confirm you produce or source these goods locally.',
        ]);

        $request->user()->update(['phone' => $data['phone']]);
        $request->user()->store()->create([
            'name' => $data['name'], 'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'province' => $data['province'], 'city' => $data['city'], 'bio' => $data['bio'],
        ]);

        User::where('role', 'admin')->each(fn ($admin) => $admin->sendNotice(
            'New store to verify', "{$data['name']} from {$data['city']} applied to sell.", route('admin.sellers.index')
        ));

        return redirect()->route('seller.status');
    }

    public function status(Request $request)
    {
        $store = $request->user()->store;
        if (! $store) {
            return redirect()->route('seller.onboarding');
        }
        if ($store->status === 'approved') {
            return redirect()->route('seller.dashboard');
        }

        return view('seller.status', compact('store'));
    }

    /** A rejected applicant can fix details and apply again. */
    public function reapply(Request $request)
    {
        $store = $request->user()->store;
        abort_unless($store && $store->status === 'rejected', 403);
        $data = $request->validate(['bio' => 'required|string|min:30|max:600']);
        $store->update(['bio' => $data['bio'], 'status' => 'pending', 'status_reason' => null]);

        return redirect()->route('seller.status');
    }
}
