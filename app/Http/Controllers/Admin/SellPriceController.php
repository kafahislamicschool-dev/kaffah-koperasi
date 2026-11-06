<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CateringContract;
use App\Models\SellPrice;
use App\Models\TransportContract;
use App\Support\SchoolFinance;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Admin mengatur harga JUAL ke orang tua.
 *
 * Harga vendor/driver tidak diinput di sini — dibaca langsung dari kontrak,
 * supaya tidak ada dua sumber kebenaran untuk biaya. Margin dihitung sebagai
 * selisih, bukan disimpan sebagai angka, sehingga selalu ikut fakta terbaru.
 *
 * Harga disimpan per periode (berlaku_dari). Menaikkan harga bulan depan
 * tidak mengubah invoice bulan lalu yang sudah dibekukan.
 */
class SellPriceController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', now('Asia/Jakarta')->format('Y-m'));

        $prices = SellPrice::with('creator')
            ->orderByDesc('berlaku_dari')
            ->orderBy('program')
            ->get();

        // Harga yang berlaku untuk periode terpilih — dasar penerbitan invoice.
        $acuan = [
            'katering' => SellPrice::forDate('katering', $periode.'-01'),
            'armada' => SellPrice::forDate('armada', $periode.'-01'),
        ];

        // Harga vendor dari kontrak aktif, untuk pratinjau margin.
        $vendor = [
            'katering' => (float) (CateringContract::where('is_active', true)->value('harga_per_porsi') ?? 0),
            'armada' => (float) (TransportContract::where('is_active', true)->value('tarif_per_jalan') ?? 0),
        ];

        $hariKatering = SchoolFinance::hariEfektifKatering($periode);
        $hariArmada = SchoolFinance::hariEfektifArmada($periode);

        return view('admin.finance.prices', compact(
            'prices', 'periode', 'acuan', 'vendor', 'hariKatering', 'hariArmada'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'program' => ['required', 'in:katering,armada'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'berlaku_dari' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_dari'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        // Satu program tidak boleh punya dua harga yang mulai di tanggal sama:
        // SellPrice::forDate() akan memilih salah satunya secara acak relatif
        // urutan insert, dan tagihan jadi tidak bisa diprediksi.
        $bentrok = SellPrice::where('program', $validated['program'])
            ->whereDate('berlaku_dari', $validated['berlaku_dari'])
            ->exists();

        if ($bentrok) {
            return back()->withErrors([
                'error' => 'Harga untuk program '.$validated['program']
                    .' dengan tanggal berlaku '.$validated['berlaku_dari']
                    .' sudah ada. Ubah tanggalnya atau hapus harga lama lebih dulu.',
            ])->withInput();
        }

        SellPrice::create($validated + ['created_by' => auth()->id()]);

        return redirect()->route('admin.finance.prices')
            ->with('success', 'Harga jual '.$validated['program'].' berhasil disimpan. Invoice baru akan memakai harga ini.');
    }

    public function destroy($id)
    {
        $price = SellPrice::findOrFail($id);

        // Harga yang sudah dipakai invoice tidak boleh dihapus: invoice
        // menyimpan snapshot sendiri, tapi menghapus acuan historis membuat
        // audit "kenapa dulu segini" tidak bisa dijawab.
        $terpakai = \App\Models\InvoiceItem::where('program', $price->program)
            ->where('unit_price', $price->harga_jual)
            ->exists();

        if ($terpakai) {
            return back()->withErrors([
                'error' => 'Harga ini sudah dipakai pada invoice yang terbit, jadi tidak bisa dihapus. '
                    .'Buat harga baru dengan tanggal berlaku ke depan untuk menggantikannya.',
            ]);
        }

        $price->delete();

        return back()->with('success', 'Harga jual dihapus.');
    }
}
