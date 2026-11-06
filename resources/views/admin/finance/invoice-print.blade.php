<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tagihan {{ $invoice->invoice_number }}</title>
    <style>
        /* Halaman ini sengaja TANPA sidebar dan TANPA framework CSS.
           Alasannya: yang membuka ini adalah admin yang mau langsung
           mencetak. Kalau ikut layout aplikasi, hasil cetaknya kepotong
           kolom navigasi dan harus diatur ulang tiap kali. */
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 0;
            padding: 24px;
            background: #f3f4f6;
        }
        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #fff;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,.1);
        }
        .kop { display: flex; justify-content: space-between; align-items: flex-start;
               border-bottom: 3px solid #138ecb; padding-bottom: 14px; margin-bottom: 20px; }
        .kop h1 { margin: 0; font-size: 18px; color: #138ecb; letter-spacing: .3px; }
        .kop p { margin: 2px 0 0; font-size: 11px; color: #6b7280; }
        .judul { text-align: right; }
        .judul strong { display: block; font-size: 15px; color: #111827; }
        .judul span { font-size: 11px; color: #6b7280; }

        .meta { display: flex; gap: 24px; margin-bottom: 20px; flex-wrap: wrap; }
        .meta div { min-width: 140px; }
        .label { font-size: 9px; text-transform: uppercase; letter-spacing: .8px; color: #9ca3af; font-weight: bold; }
        .nilai { font-size: 13px; font-weight: bold; margin-top: 2px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .6px;
             color: #6b7280; border-bottom: 1px solid #e5e7eb; padding: 8px 6px; }
        td { padding: 8px 6px; border-bottom: 1px solid #f3f4f6; font-size: 11.5px; }
        .kanan { text-align: right; }
        .tengah { text-align: center; }

        .total-box { margin-left: auto; width: 300px; }
        .baris-total { display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; }
        .baris-total.tebal { border-top: 2px solid #138ecb; margin-top: 6px; padding-top: 8px;
                             font-size: 14px; font-weight: bold; color: #138ecb; }
        .baris-total.sisa { color: #b45309; font-weight: bold; }

        .catatan { margin-top: 22px; padding: 12px; background: #f9fafb;
                   border-left: 3px solid #138ecb; font-size: 10.5px; color: #4b5563; line-height: 1.6; }
        .ttd { margin-top: 32px; display: flex; justify-content: space-between; font-size: 11px; }
        .ttd div { text-align: center; width: 180px; }
        .ttd .garis { margin-top: 48px; border-top: 1px solid #9ca3af; padding-top: 4px; color: #6b7280; }

        .aksi { max-width: 780px; margin: 0 auto 16px; display: flex; gap: 8px; }
        .btn { display: inline-block; padding: 9px 18px; border-radius: 6px; font-size: 12px;
               font-weight: bold; text-decoration: none; border: none; cursor: pointer; }
        .btn-utama { background: #138ecb; color: #fff; }
        .btn-abu { background: #e5e7eb; color: #374151; }

        @media print {
            body { background: #fff; padding: 0; font-size: 11px; }
            .sheet { box-shadow: none; border-radius: 0; padding: 0; max-width: 100%; }
            .aksi { display: none !important; }
            @page { margin: 14mm; }
        }
    </style>
</head>
<body>

<div class="aksi">
    <button class="btn btn-utama" onclick="window.print()">Cetak / Simpan PDF</button>
    <a class="btn btn-abu" href="{{ route('admin.finance.invoices.show', $invoice->id) }}">&larr; Kembali ke tagihan</a>
</div>

<div class="sheet">

    <div class="kop">
        <div>
            <h1>KAFFAH ISLAMIC SCHOOL</h1>
            <p>Layanan Katering &amp; Antar-Jemput Siswa</p>
        </div>
        <div class="judul">
            <strong>TAGIHAN ORANG TUA</strong>
            <span>{{ $invoice->invoice_number }}</span>
        </div>
    </div>

    <div class="meta">
        <div>
            <p class="label">Nama Siswa</p>
            <p class="nilai">{{ $invoice->student_name }}</p>
        </div>
        <div>
            <p class="label">Kelas</p>
            <p class="nilai">{{ $invoice->class_name ?? '—' }}</p>
        </div>
        <div>
            <p class="label">Periode</p>
            <p class="nilai">{{ \Carbon\Carbon::parse($invoice->periode.'-01')->translatedFormat('F Y') }}</p>
        </div>
        <div>
            <p class="label">Jatuh Tempo</p>
            <p class="nilai">{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Program</th>
                <th>Keterangan</th>
                <th class="tengah">Qty</th>
                <th class="kanan">Harga</th>
                <th class="kanan">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ ucfirst($item->program) }}</td>
                    <td>{{ $item->keterangan }}</td>
                    <td class="tengah">{{ number_format($item->qty, 0, ',', '.') }}</td>
                    {{-- Yang tampil hanya harga JUAL. Harga vendor tidak
                         pernah dicetak di dokumen orang tua. --}}
                    <td class="kanan">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-box">
        <div class="baris-total tebal">
            <span>Total Tagihan</span>
            <span>Rp {{ number_format($invoice->total, 0, ',', '.') }}</span>
        </div>
        <div class="baris-total">
            <span>Sudah Dibayar</span>
            <span>Rp {{ number_format($invoice->paidAmount(), 0, ',', '.') }}</span>
        </div>
        <div class="baris-total sisa">
            <span>Sisa Tagihan</span>
            <span>Rp {{ number_format($invoice->outstanding(), 0, ',', '.') }}</span>
        </div>
    </div>

    @if ($invoice->payments->isNotEmpty())
        <p class="label" style="margin-top:22px;">Riwayat Pembayaran</p>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th>Catatan</th>
                    <th class="kanan">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments as $p)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($p->paid_at)->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($p->method) }}</td>
                        <td>{{ $p->reference ?: '—' }}</td>
                        <td class="kanan">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($invoice->outstanding() > 0)
        <div class="catatan">
            <strong>Sisa tagihan Rp {{ number_format($invoice->outstanding(), 0, ',', '.') }}</strong>
            dapat dibayar bertahap. Pembayaran dicatat oleh bagian keuangan sekolah.
            @if ($invoice->due_date && $invoice->due_date->isPast())
                <br><span style="color:#b91c1c;">Tagihan ini sudah melewati jatuh tempo.</span>
            @endif
        </div>
    @else
        <div class="catatan" style="border-left-color:#059669;">
            <strong style="color:#059669;">Tagihan sudah lunas.</strong> Terima kasih atas pembayarannya.
        </div>
    @endif

    <div class="ttd">
        <div>
            <p>Orang Tua / Wali</p>
            <p class="garis">( .......................... )</p>
        </div>
        <div>
            <p>Bagian Keuangan</p>
            <p class="garis">( .......................... )</p>
        </div>
    </div>

</div>

</body>
</html>
