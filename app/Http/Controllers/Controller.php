<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Hanya super admin dan admin SPMI yang boleh mengubah data mutu.
     */
    protected function pastikanKelolaSpmi(): void
    {
        abort_unless(auth()->user()?->isAdminSpmi(), 403);
    }

    /**
     * Staf internal boleh melihat halaman admin SPMI & AMI (read-only).
     * Dosen dan mahasiswa hanya boleh membuka halaman Informasi Mutu.
     */
    protected function pastikanStafMutu(): void
    {
        abort_unless(auth()->user()?->isStafMutu(), 403);
    }

    /**
     * Aliran CSV dengan BOM UTF-8, pemisah titik koma, dan proteksi formula.
     *
     * @param  array<int, string>  $header
     * @param  iterable<int, array<int, mixed>>  $baris
     */
    protected function unduhCsv(string $namaBerkas, array $header, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $header, ';');

            foreach ($baris as $row) {
                fputcsv($handle, array_map(fn ($nilai) => $this->amanUntukCsv($nilai), $row), ';');
            }

            fclose($handle);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function amanUntukCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}
