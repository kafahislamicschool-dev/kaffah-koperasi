<?php

namespace App\Http\Controllers;

use App\Models\ContractPayment;
use App\Models\TransportPayment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu pintu untuk menampilkan bukti transfer.
 *
 * File disimpan di disk privat (storage/app/private), jadi tidak bisa
 * diakses lewat /storage langsung. Setiap permintaan melewati auth dan
 * cek kepemilikan: admin bebas, vendor hanya boleh bukti pembayaran ke
 * kontrak miliknya, driver hanya kontrak binaannya.
 */
class PaymentProofController extends Controller
{
    public function show(string $type, int $id): StreamedResponse
    {
        $user = auth()->user();

        if ($type === 'katering') {
            $payment = ContractPayment::with('contract')->findOrFail($id);
            $disk = 'local';
        } elseif ($type === 'armada') {
            $payment = TransportPayment::with('contract')->findOrFail($id);
            $disk = 'local';
        } else {
            abort(404);
        }

        if (! $payment->payment_proof_path) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        $allowed = $user->role === 'admin'
            || ($type === 'katering' && $payment->contract?->vendor_id === $user->id)
            || ($type === 'armada' && $payment->contract?->driver_id === $user->id);

        if (! $allowed) {
            abort(403, 'Anda tidak berhak melihat bukti transfer ini.');
        }

        // `response()` = inline di browser (bukan unduhan), tetap lewat auth.
        return Storage::disk($disk)->response($payment->payment_proof_path);
    }
}
