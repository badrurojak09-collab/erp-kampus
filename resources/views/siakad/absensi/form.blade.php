@extends('layouts.app')

@section('judul', 'Absensi Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kelas->mataKuliah?->nama }}</h2>
                    <p class="text-sm text-slate-500">{{ $kelas->jadwal }} &middot; {{ $kelas->ruang }} &middot; {{ $kelas->dosen?->nama }}</p>
                </div>
                <a href="{{ route('kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>

            <div class="mt-4 flex flex-wrap gap-1">
                @php $jumlahTab = count($jadwalPertemuan ?? []) ?: config('siakad.pertemuan_maksimal', 16); @endphp
                @for ($i = 1; $i <= $jumlahTab; $i++)
                    <a href="{{ route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => $i]) }}"
                       title="{{ isset($jadwalPertemuan[$i - 1]) ? $jadwalPertemuan[$i - 1]->format('d/m/Y') : 'Pertemuan '.$i }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $i === $pertemuan ? 'bg-indigo-600 text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-100' }}">
                        {{ $i }}
                    </a>
                @endfor
            </div>
        </div>

        <form method="POST" action="{{ route('absensi.update', ['kelas' => $kelas, 'pertemuan' => $pertemuan]) }}"
              class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">
                    Pertemuan ke-{{ $pertemuan }}
                    @if (! empty($tanggalPertemuan))
                        <span class="font-normal text-slate-500">&middot; {{ $tanggalPertemuan->locale('id')->translatedFormat('l, d F Y') }}</span>
                    @endif
                </h3>
                <span class="text-xs text-slate-500">{{ $mahasiswa->count() }} mahasiswa terdaftar</span>
            </div>

            @if ($errors->any())
                <div class="mx-5 mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Status Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($mahasiswa as $mhs)
                            @php
                                $statusTerpilih = old('status.'.$mhs->id, $absensi->get($mhs->id)?->status);
                            @endphp
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $mhs->nim }}</td>
                                <td class="px-5 py-3">{{ $mhs->nama }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($pilihanStatus as $nilai => $label)
                                            <label class="flex items-center gap-1.5 text-sm text-slate-700">
                                                <input type="radio" name="status[{{ $mhs->id }}]" value="{{ $nilai }}"
                                                       @checked($statusTerpilih === $nilai)
                                                       class="h-4 w-4 border-slate-300 text-indigo-600">
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-10 text-center text-slate-500">Belum ada mahasiswa dengan KRS disetujui pada kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($mahasiswa->isNotEmpty())
                <div class="border-t border-slate-200 px-5 py-4">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        Simpan Absensi
                    </button>
                </div>
            @endif
        </form>
    </div>
@endsection
