@extends('layouts.app')
@section('judul','Pemetaan CPMK-CPL')
@section('konten')
<form method="POST" action="{{ route('obe.cpmk.cpl.simpan',$cpmk) }}">@csrf
<table class="w-full text-sm">
@foreach($daftarCpl as $cpl)
<tr>
<td>{{ $cpl->kode }}</td>
<td><input type="checkbox" name="cpl[{{ $cpl->id }}][aktif]" value="1" @checked($terpilih->has($cpl->id))></td>
<td><input type="number" step="0.01" name="cpl[{{ $cpl->id }}][bobot]" value="{{ $terpilih->get($cpl->id)?->pivot->bobot }}"></td>
</tr>
@endforeach
</table>
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@endsection
