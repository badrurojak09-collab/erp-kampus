@extends('layouts.app')
@section('judul','Laporan OBE')
@section('konten')
<form method="GET" action="{{ route('obe.laporan.index') }}">
<select name="prodi_id">@foreach($daftarProdi as $p)<option value="{{ $p->id }}" @selected($prodi->id==$p->id)>{{ $p->nama }}</option>@endforeach</select>
<select name="tahun_akademik_id">@foreach($daftarTahun as $t)<option value="{{ $t->id }}" @selected($tahun?->id==$t->id)>{{ $t->tahun }} {{ $t->semester }}</option>@endforeach</select>
<button type="submit">Tampilkan</button>
</form>
<a href="{{ route('obe.laporan.pdf',['prodi_id'=>$prodi->id,'tahun_akademik_id'=>$tahun?->id]) }}">PDF</a>
<a href="{{ route('obe.laporan.xlsx',['prodi_id'=>$prodi->id,'tahun_akademik_id'=>$tahun?->id]) }}">XLSX</a>
<a href="{{ route('obe.laporan.csv',['prodi_id'=>$prodi->id,'tahun_akademik_id'=>$tahun?->id]) }}">CSV</a>
<table class="w-full text-sm mt-3"><tbody>
@foreach($cplList as $cpl)
<tr><td>{{ $cpl->kode }}</td><td>{{ $cpl->kategori }}</td><td>{{ $cplNilai[$cpl->id] }}</td></tr>
@endforeach
</tbody></table>
@endsection
