@extends('layouts.app')

@section('judul', 'Perwalian')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Catatan Perwalian</h2>
            <p class="mt-1 text-sm text-slate-500">Dosen Wali: {{ $mahasiswa->dosenWali?->nama }}</p>
        </div>

        @forelse ($catatan as $item)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-slate-900">{{ $item->judul }}</p>
                <p class="text-xs text-slate-500">
                    {{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->label_jenis }} &middot; {{ $item->label_status }}
                </p>
                <p class="mt-3 text-sm text-slate-700">{{ $item->isi }}</p>
                @if ($item->tindak_lanjut)
                    <p class="mt-2 text-sm text-slate-600"><span class="font-medium">Tindak lanjut:</span> {{ $item->tindak_lanjut }}</p>
                @endif
                @if ($item->is_pertemuan)
                    <p class="mt-2 text-sm text-slate-600"><span class="font-medium">Kehadiran:</span> {{ $item->mahasiswa_hadir ? 'Hadir' : 'Tidak hadir' }}</p>
                    @if ($item->hasil_pertemuan)
                        <p class="mt-1 text-sm text-slate-600"><span class="font-medium">Hasil:</span> {{ $item->hasil_pertemuan }}</p>
                    @endif
                @endif
                @if ($item->tanggapan_mahasiswa)
                    <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="font-medium text-slate-700">Tanggapan Anda</p>
                        <p class="text-slate-600">{{ $item->tanggapan_mahasiswa }}</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('perwalian.catatan.tanggapi', $item) }}" class="mt-3 space-y-2">
                        @csrf
                        <textarea name="tanggapan_mahasiswa" rows="2" placeholder="Tanggapan Anda" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Tanggapan</button>
                    </form>
                @endif
                <div class="mt-3">
                    <form method="POST" action="{{ route('perwalian.catatan.baca', $item) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            Tandai sudah dibaca
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada catatan perwalian.</div>
        @endforelse
    </div>
@endsection
