<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    /**
     * Display user settings and preferences.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        return view('settings.index', compact('user'));
    }

    /**
     * Update user settings and preferences.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            // Profile Information
            'name' => 'nullable|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id)
            ],

            // Password (optional - only if changing)
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => [
                'nullable',
                'required_with:current_password',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],

            // Business Information
            'business_name' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:255',
            'target_industry' => 'nullable|string|max:255',

            // Notification Preferences
            'email_notifications' => 'boolean',
            'weekly_report' => 'boolean',
            'lead_notifications' => 'boolean',
            'insight_notifications' => 'boolean',

            // Time Zone
            'timezone' => 'nullable|string|timezone',

            // Currency
            'currency' => ['nullable', 'string', Rule::in(['USD', 'EUR', 'GBP', 'CAD', 'AUD'])],

            // Ideal Client Profile
            'ideal_client_industries' => 'nullable|array',
            'ideal_client_industries.*' => 'string|max:255',
            'ideal_project_types' => 'nullable|array',
            'ideal_project_types.*' => 'string|max:255',
            'minimum_project_value' => 'nullable|numeric|min:0',
        ]);

        // Handle password change
        if ($request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return redirect()
                    ->route('settings.index')
                    ->with('error', 'Current password is incorrect.');
            }

            $validated['password'] = Hash::make($request->new_password);
        }

        // Remove password fields from validated data if not changing
        unset($validated['current_password'], $validated['new_password'], $validated['new_password_confirmation']);

        // Update user
        $user->update($validated);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Settings updated successfully!');
    }

    /**
     * Update user password.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],
        ]);

        // Check if current password is correct
        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Current password is incorrect.');
        }

        // Update password
        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Password updated successfully!');
    }

    /**
     * Update user preferences.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePreferences(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email_notifications' => 'nullable|boolean',
            'ai_insights' => 'nullable|boolean',
            'auto_sync' => 'nullable|boolean',
        ]);

        // Convert checkbox values (checkboxes send '1' or are absent)
        $preferences = [
            'email_notifications' => $request->has('email_notifications'),
            'ai_insights' => $request->has('ai_insights'),
            'auto_sync' => $request->has('auto_sync'),
        ];

        $user->update($preferences);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Preferences updated successfully!');
    }

    /**
     * Delete user account and all associated data.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy()
    {
        $user = Auth::user();

        // Log the user out
        Auth::logout();

        // Invalidate the session
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        // Delete the user (cascading deletes will handle related data)
        $user->delete();

        return redirect()
            ->route('login')
            ->with('success', 'Your account has been permanently deleted.');
    }
}
