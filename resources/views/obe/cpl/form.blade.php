@extends('layouts.app')
@section('judul','Form CPL')
@section('konten')
<form method="POST" action="{{ $item->id ? route('obe.cpl.update',$item) : route('obe.cpl.store') }}">
@csrf @if($item->id) @method('PUT') @endif
<select name="prodi_id">@foreach($daftarProdi as $p)<option value="{{ $p->id }}" @selected($item->prodi_id==$p->id)>{{ $p->nama }}</option>@endforeach</select>
<select name="kurikulum_id"><option value="">-</option>@foreach($daftarKurikulum as $k)<option value="{{ $k->id }}" @selected($item->kurikulum_id==$k->id)>{{ $k->nama }}</option>@endforeach</select>
<input name="kode" value="{{ $item->kode }}" placeholder="kode">
<select name="kategori">@foreach(['sikap','pengetahuan','keterampilan_umum','keterampilan_khusus'] as $k)<option value="{{ $k }}" @selected($item->kategori==$k)>{{ $k }}</option>@endforeach</select>
<textarea name="deskripsi">{{ $item->deskripsi }}</textarea>
<input name="urutan" value="{{ $item->urutan }}" type="number">
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@endsection
