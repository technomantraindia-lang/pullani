<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function show(Request $request): View
    {
        $admin = $request->user();
        abort_unless($admin?->isAdmin(), 403, 'Only administrators can access Admin Profile.');

        return view('admin.profile', compact('admin'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin?->isAdmin(), 403, 'Only administrators can update Admin Profile.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'designation' => ['nullable', 'string', 'max:100'],
        ]);

        $admin->update($data);

        return redirect()->route('admin-profile.show')
            ->with('success', 'Admin profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin?->isAdmin(), 403, 'Only administrators can change Admin Password.');

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'password.required' => 'Please enter a new password.',
            'password.min' => 'New password must be at least 6 characters.',
            'password.confirmed' => 'New password and confirm password do not match.',
        ]);

        if (! Hash::check($data['current_password'], (string) $admin->password)) {
            return back()
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $admin->update([
            'password' => $data['password'],
        ]);

        $request->session()->regenerateToken();

        return redirect()->route('admin-profile.show')
            ->with('success', 'Admin password updated successfully.');
    }
}
