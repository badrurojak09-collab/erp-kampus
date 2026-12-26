@extends('layouts.app')

@section('judul', 'Penampil Dokumen')

@section('konten')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">{{ $karya->judul }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ $karya->mahasiswa?->nama }} &middot; {{ $karya->prodi?->nama }} &middot; {{ $karya->tahun_terbit }}</p>
    </div>

    @php
        $driveId = $karya->file_drive_id ?: $karya->link_file_id;
        $isGdrive = $karya->file_drive_id || $karya->link_jenis === 'gdrive';
        $isLokal = $karya->sumber_file === 'unggah' && ! $karya->file_drive_id && $karya->file_path;
    @endphp

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        @if ($isGdrive && $driveId)
            <iframe src="https://drive.google.com/file/d/{{ $driveId }}/preview" class="h-[70vh] w-full rounded-lg border" allow="autoplay"></iframe>
            <div class="mt-3">
                <a href="https://drive.google.com/file/d/{{ $driveId }}/view" target="_blank" class="text-sm text-indigo-600 hover:text-indigo-800">Buka di tab baru</a>
            </div>
        @elseif ($isLokal)
            @if (str_contains((string) $karya->file_mime, 'pdf'))
                <iframe src="{{ route('repositori.stream', $karya) }}" class="h-[70vh] w-full rounded-lg border"></iframe>
            @elseif (str_contains((string) $karya->file_mime, 'image'))
                <img src="{{ route('repositori.stream', $karya) }}" alt="{{ $karya->file_nama }}" class="max-h-[70vh] w-full object-contain">
            @elseif (str_contains((string) $karya->file_mime, 'text'))
                <iframe src="{{ route('repositori.stream', $karya) }}" class="h-[70vh] w-full rounded-lg border"></iframe>
            @else
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center">
                    <p class="text-sm text-slate-600">Berkas tidak dapat dipratinjau di dalam aplikasi.</p>
                    <a href="{{ route('repositori.download', $karya) }}" class="mt-3 inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Unduh Berkas</a>
                </div>
            @endif
        @elseif ($karya->sumber_file === 'link')
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center">
                <p class="text-sm text-slate-600">Pratinjau tidak tersedia. Buka tautan di tab baru.</p>
                <a href="{{ $karya->link_url }}" target="_blank" rel="noopener" class="mt-3 inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buka di Tab Baru</a>
            </div>
        @else
            <p class="text-sm text-slate-500">Dokumen tidak tersedia.</p>
        @endif
    </div>
</div>
@endsection