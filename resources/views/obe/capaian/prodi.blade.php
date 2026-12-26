@extends('layouts.app')
@section('judul','Capaian Prodi')
@section('konten')
<form method="GET" action="{{ route('obe.capaian.prodi') }}">
<select name="prodi_id">@foreach($daftarProdi as $p)<option value="{{ $p->id }}" @selected($prodi->id==$p->id)>{{ $p->nama }}</option>@endforeach</select>
<select name="tahun_akademik_id">@foreach($daftarTahun as $t)<option value="{{ $t->id }}" @selected($tahun?->id==$t->id)>{{ $t->tahun }} {{ $t->semester }}</option>@endforeach</select>
<button type="submit">Tampilkan</button>
</form>
<h3>CPL</h3>
@foreach($cplList as $cpl)
<div style="margin-bottom:8px;">
<span>{{ $cpl->kode }}</span>
<div style="background:#e5e7eb;height:12px;width:100%;"><div style="background:#15803d;height:12px;width:{{ min(100,$cplNilai[$cpl->id] ?? 0) }}%;"></div></div>
<span>{{ $cplNilai[$cpl->id] }}</span>
</div>
@endforeach
<h3>Kelas</h3>
<ul>@foreach($kelasList as $k)<li>{{ $k->mataKuliah?->kode }} {{ $k->kode_kelas }}</li>@endforeach</ul>
@endsection
