@extends('layouts.app')
@section('judul','Matriks CPL-MK')
@section('konten')
<form method="POST" action="{{ route('obe.cpl.matriks.simpan',$cpl) }}">@csrf
<table class="w-full text-sm">
@foreach($daftarMk as $mk)
<tr>
<td>{{ $mk->kode }} {{ $mk->nama }}</td>
<td><input type="checkbox" name="mk[{{ $mk->id }}][aktif]" value="1" @checked($terpilih->has($mk->id))></td>
<td><input type="number" step="0.01" name="mk[{{ $mk->id }}][bobot]" value="{{ $terpilih->get($mk->id)?->pivot->bobot }}"></td>
</tr>
@endforeach
</table>
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@endsection
