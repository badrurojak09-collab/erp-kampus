@extends('layouts.app')
@section('judul','Form Profil Lulusan')
@section('konten')
<form method="POST" action="{{ $item->id ? route('obe.profil.update',$item) : route('obe.profil.store') }}">
@csrf @if($item->id) @method('PUT') @endif
<select name="prodi_id">@foreach($daftarProdi as $p)<option value="{{ $p->id }}" @selected($item->prodi_id==$p->id)>{{ $p->nama }}</option>@endforeach</select>
<input name="kode" value="{{ $item->kode }}" placeholder="kode">
<input name="nama" value="{{ $item->nama }}" placeholder="nama">
<textarea name="deskripsi">{{ $item->deskripsi }}</textarea>
<input name="urutan" value="{{ $item->urutan }}" type="number">
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@endsection
