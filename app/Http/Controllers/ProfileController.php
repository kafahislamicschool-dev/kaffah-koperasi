<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information (Name & Email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the user's specific detail (Vendor / Driver).
     */
    public function updateDetail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'vendor') {
            $validated = $request->validate([
                'nama_katering' => ['required', 'string', 'max:255'],
                'kontak_pic' => ['required', 'string', 'max:50'],
                'alamat' => ['nullable', 'string'],
            ]);
            
            // Update atau Create data di tabel vendors
            $user->vendor()->updateOrCreate(
                ['user_id' => $user->id],
                $validated
            );
            
        } elseif ($user->role === 'driver') {
            $validated = $request->validate([
                'nomor_sim' => ['nullable', 'string', 'max:50'],
                'plat_nomor' => ['required', 'string', 'max:20'],
                'jenis_kendaraan' => ['nullable', 'string', 'max:100'],
                'kapasitas_kursi' => ['required', 'integer', 'min:1'],
                'kontak_darurat' => ['nullable', 'string', 'max:50'],
            ]);
            
            // Update atau Create data di tabel drivers
            $user->driver()->updateOrCreate(
                ['user_id' => $user->id],
                $validated
            );
        }

        return Redirect::route('profile.edit')->with('status', 'detail-updated');
    }
}