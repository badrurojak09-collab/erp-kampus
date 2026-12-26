@include('partials.kop')
<h2>Laporan OBE {{ $prodi->nama }}</h2>
<table border="1" cellpadding="4" cellspacing="0" width="100%">
<tr><th>CPL</th><th>Kategori</th><th>Nilai</th></tr>
@foreach($cplList as $cpl)
<tr><td>{{ $cpl->kode }}</td><td>{{ $cpl->kategori }}</td><td>{{ $cplNilai[$cpl->id] }}</td></tr>
@endforeach
</table>
