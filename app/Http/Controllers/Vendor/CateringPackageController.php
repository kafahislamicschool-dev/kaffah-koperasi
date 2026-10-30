<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\CateringPackage;
use Illuminate\Http\Request;

class CateringPackageController extends Controller
{
    public function index()
    {
        // Hanya ambil paket milik vendor yang sedang login
        $packages = CateringPackage::where('vendor_id', auth()->id())->latest()->get();
        return view('vendor.packages.index', compact('packages'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_paket' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'min:0'],
        ]);

        CateringPackage::create([
            'vendor_id' => auth()->id(),
            'nama_paket' => $request->nama_paket,
            'deskripsi' => $request->deskripsi,
            'harga' => $request->harga,
            'is_active' => true,
        ]);

        return redirect()->route('vendor.packages.index')->with('success', 'Paket katering berhasil ditambahkan.');
    }

    public function update(Request $request, CateringPackage $package)
    {
        // Pastikan paket milik vendor yang bersangkutan
        if ($package->vendor_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'nama_paket' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $package->update([
            'nama_paket' => $request->nama_paket,
            'deskripsi' => $request->deskripsi,
            'harga' => $request->harga,
            'is_active' => $request->is_active,
        ]);

        return redirect()->route('vendor.packages.index')->with('success', 'Paket katering berhasil diperbarui.');
    }

    public function destroy(CateringPackage $package)
    {
        if ($package->vendor_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $package->delete();

        return redirect()->route('vendor.packages.index')->with('success', 'Paket katering berhasil dihapus.');
    }
}