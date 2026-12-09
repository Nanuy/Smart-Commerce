<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:30',
            'recipient_name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^(\+62|0)8[0-9]{7,12}$/'],
            'street' => 'required|string|max:200',
            'city' => 'required|string|max:80',
            'province' => 'required|string|max:80',
            'postal_code' => 'required|digits:5',
        ], ['phone.regex' => 'Use an Indonesian mobile number, e.g. 081234567890.']);

        $user = $request->user();
        $data['is_default'] = ! $user->addresses()->exists();
        $address = $user->addresses()->create($data + ['label' => 'Home']);

        return redirect()->route('checkout.show', ['address' => $address->id])->with('status', 'Address saved.');
    }
}
