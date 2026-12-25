<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\UnggahanService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnggahanController extends Controller
{
    public function buktiPembayaran(Pembayaran $pembayaran, UnggahanService $unggahan): Response|StreamedResponse
    {
        $this->authorize('view', $pembayaran->tagihan);

        if ($pembayaran->bukti_bayar_drive_id) {
            $isi = $unggahan->unduhDariDrive($pembayaran->bukti_bayar_drive_id);

            if ($isi === null) {
                abort(404, 'Berkas tidak ditemukan.');
            }

            return response($isi, 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="bukti-pembayaran"',
            ]);
        }

        if ($pembayaran->bukti_bayar && Storage::disk('unggahan')->exists($pembayaran->bukti_bayar)) {
            return Storage::disk('unggahan')->response($pembayaran->bukti_bayar);
        }

        abort(404, 'Berkas tidak ditemukan.');
    }
}
