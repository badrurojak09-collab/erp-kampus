@extends('layouts.app')

@section('judul', 'RPS')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Rencana Pembelajaran Semester (RPS)</h2>
                    <p class="mt-1 text-sm poles-body">Daftar RPS per kelas atau mata kuliah.</p>
                </div>
                <a href="{{ route('obe.rps.create') }}" class="poles-btn poles-btn-primary">Tambah RPS</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Judul</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Mata Kuliah</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kelas</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Dosen</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->judul }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->mataKuliah?->kode ?? $item->kelas?->mataKuliah?->kode ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->kelas?->kode_kelas ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->dosen?->nama ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('obe.rps.edit', $item) }}"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            Ubah
                                        </a>
                                        <a href="{{ route('obe.rps.pdf', $item) }}" target="_blank"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            PDF
                                        </a>
                                        <form method="POST" action="{{ route('obe.rps.copy', $item) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                                Salin
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('obe.rps.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus RPS ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="poles-btn" style="min-height:32px;padding:4px 12px;font-size:12px;border-color:#fecaca;color:#b91c1c;background:#fff;">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada RPS. Tambahkan RPS pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $daftar->links() }}
            </div>
        </div>
    </div>
@endsection
