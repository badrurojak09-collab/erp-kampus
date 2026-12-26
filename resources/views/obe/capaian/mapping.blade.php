@extends('layouts.app')
@section('judul','Pemetaan Komponen Nilai ke CPMK')
@section('konten')
<form method="POST" action="{{ route('obe.capaian.mapping.simpan',$kelas) }}">@csrf
@foreach($komponen as $kom)
<h4>{{ $kom->nama }}</h4>
@foreach($cpmkList as $cpmk)
<label><input type="checkbox" name="cpmk[{{ $kom->id }}][{{ $cpmk->id }}][aktif]" value="1" @checked(($terpilih->get($kom->id)?->firstWhere('cpmk_id',$cpmk->id)))> {{ $cpmk->kode }}</label>
<input type="number" name="cpmk[{{ $kom->id }}][{{ $cpmk->id }}][bobot]" value="{{ $terpilih->get($kom->id)?->firstWhere('cpmk_id',$cpmk->id)?->bobot ?? 100 }}">
@endforeach
@endforeach
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@endsection
