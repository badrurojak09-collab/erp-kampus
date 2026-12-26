@extends('layouts.app')
@section('judul','Form RPS')
@section('konten')
<form method="POST" action="{{ $item->id ? route('obe.rps.update',$item) : route('obe.rps.store') }}">
@csrf @if($item->id) @method('PUT') @endif
<select name="kelas_id"><option value="">-</option>@foreach($daftarKelas as $k)<option value="{{ $k->id }}" @selected($item->kelas_id==$k->id)>{{ $k->mataKuliah?->kode }} {{ $k->kode_kelas }}</option>@endforeach</select>
<select name="mata_kuliah_id"><option value="">-</option>@foreach($daftarMk as $mk)<option value="{{ $mk->id }}" @selected($item->mata_kuliah_id==$mk->id)>{{ $mk->kode }}</option>@endforeach</select>
<input name="judul" value="{{ $item->judul }}" placeholder="judul">
<textarea name="deskripsi">{{ $item->deskripsi }}</textarea>
<textarea name="referensi">{{ $item->referensi }}</textarea>
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@if($item->id)
<h3 class="mt-4 font-semibold">Pertemuan</h3>
<form method="POST" action="{{ route('obe.rps.pertemuan.store',$item) }}">@csrf
<input name="minggu" type="number" placeholder="minggu">
<select name="sub_cpmk_id"><option value="">-</option>@foreach($daftarSub as $sub)<option value="{{ $sub->id }}">{{ $sub->kode }}</option>@endforeach</select>
<textarea name="materi" placeholder="materi"></textarea>
<input name="metode" placeholder="metode">
<input name="bentuk_penilaian" placeholder="bentuk penilaian">
<input name="bobot" type="number" step="0.01" placeholder="bobot">
<button type="submit">Tambah Pertemuan</button>
</form>
@foreach($item->pertemuan as $p)
<div class="mt-2">{{ $p->minggu }} - {{ $p->materi }}
<form method="POST" action="{{ route('obe.rps.pertemuan.destroy',$p) }}" style="display:inline">@csrf @method('DELETE')<button>Hapus</button></form>
</div>
@endforeach
@endif
@endsection
