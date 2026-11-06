<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
                'bank_name' => ['nullable', 'string', 'max:100'],
                'bank_account' => ['nullable', 'string', 'max:50'],
                'bank_account_name' => ['nullable', 'string', 'max:255'],
            ], [
                'nama_katering.required' => 'Nama katering / usaha dapur wajib diisi.',
                'kontak_pic.required' => 'Nomor WhatsApp / Kontak PIC wajib diisi.',
            ]);

            // Update atau Create data di tabel vendors
            $user->vendor()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_katering' => $validated['nama_katering'],
                    'kontak_pic' => $validated['kontak_pic'],
                    'alamat' => $validated['alamat'] ?? null,
                ]
            );

            // Update informasi rekening bank pencairan pada user
            $user->update([
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account' => $validated['bank_account'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
            ]);

        } elseif ($user->role === 'driver') {
            $validated = $request->validate([
                'nomor_sim' => ['nullable', 'string', 'max:50'],
                'plat_nomor' => ['required', 'string', 'max:20'],
                'jenis_kendaraan' => ['nullable', 'string', 'max:100'],
                'kapasitas_kursi' => ['required', 'integer', 'min:1'],
                'kontak_darurat' => ['nullable', 'string', 'max:50'],
                // Nomor ini dipakai untuk tautan WhatsApp ke driver. Tanpa
                // validasi format, nomor 9 digit seperti `089271636` lolos
                // (live) padahal wa.me menolaknya — tautan komunikasi mati
                // tanpa error di mana pun.
                'no_telepon' => ['required', 'string', 'min:10', 'max:20', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
                'bank_name' => ['nullable', 'string', 'max:100'],
                'bank_account' => ['nullable', 'string', 'max:50'],
                'bank_account_name' => ['nullable', 'string', 'max:255'],
            ], [
                'no_telepon.required' => 'Nomor WhatsApp / telepon pribadi driver wajib diisi.',
                'no_telepon.min' => 'Nomor WhatsApp terlalu pendek. Gunakan format 08xxxxxxxxxx.',
                'no_telepon.regex' => 'Format nomor tidak valid. Gunakan 08xxxxxxxxxx atau +628xxxxxxxxxx.',
            ]);

            // Update atau Create data di tabel drivers
            $user->driver()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nomor_sim' => $validated['nomor_sim'] ?? null,
                    'plat_nomor' => $validated['plat_nomor'],
                    'jenis_kendaraan' => $validated['jenis_kendaraan'] ?? null,
                    'kapasitas_kursi' => $validated['kapasitas_kursi'],
                    'kontak_darurat' => $validated['kontak_darurat'] ?? null,
                    'no_telepon' => $validated['no_telepon'],
                ]
            );

            // Update informasi rekening bank pencairan pada user
            $user->update([
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account' => $validated['bank_account'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
            ]);
        }

        return Redirect::route('profile.edit')->with('status', 'detail-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
