<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSistem;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index(BackupService $backup): View
    {
        Gate::authorize('view', PengaturanSistem::aktif());

        return view('pengaturan.backup', [
            'daftar' => $backup->daftar(),
            'direktori' => $backup->direktori(),
        ]);
    }

    public function store(BackupService $backup): RedirectResponse
    {
        Gate::authorize('update', PengaturanSistem::aktif());

        try {
            $hasil = $backup->buat();
        } catch (\Throwable $e) {
            return back()->with('galat', 'Backup gagal dibuat: '.$e->getMessage());
        }

        return redirect()
            ->route('backup.index')
            ->with('sukses', 'Backup '.$hasil['nama'].' berhasil dibuat.');
    }

    public function download(string $berkas, BackupService $backup): BinaryFileResponse
    {
        Gate::authorize('view', PengaturanSistem::aktif());

        abort_unless(preg_match('/^backup-\d{8}-\d{6}\.sql\.gz$/', $berkas) === 1, 404);

        $path = $backup->direktori().DIRECTORY_SEPARATOR.$berkas;

        abort_unless(is_file($path), 404);

        return response()->download($path, $berkas, ['Content-Type' => 'application/gzip']);
    }
}
