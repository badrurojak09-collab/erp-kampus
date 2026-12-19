@php
    $ipkTampil = $ipk === null ? '-' : number_format($ipk, 2, ',', '.');
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6 print:border-0 print:shadow-none">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">{{ $mahasiswa->nama }}</h2>
            <p class="text-sm text-slate-600">
                {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }} ({{ $mahasiswa->prodi?->jenjang }})
            </p>
            <p class="text-xs text-slate-500">
                @if ($mahasiswa->prodi?->fakultas){{ $mahasiswa->prodi->fakultas->nama }} &middot; @endif
                Angkatan {{ $mahasiswa->angkatan }}
            </p>
        </div>
        <div class="grid w-full grid-cols-3 gap-2 text-center sm:w-auto sm:gap-3">
            <div class="rounded-xl bg-indigo-50 px-2 py-2 sm:px-4">
                <p class="text-xs text-indigo-700">IPK</p>
                <p class="text-lg font-bold text-indigo-800">{{ $ipkTampil }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50 px-2 py-2 sm:px-4">
                <p class="text-xs text-emerald-700">SKS Lulus</p>
                <p class="text-lg font-bold text-emerald-800">{{ $sksLulus }}</p>
            </div>
            <div class="rounded-xl bg-amber-50 px-2 py-2 sm:px-4">
                <p class="text-xs text-amber-700">Predikat</p>
                <p class="text-sm font-semibold text-amber-800">{{ $predikat ?? '-' }}</p>
            </div>
        </div>
    </div>
</div>
