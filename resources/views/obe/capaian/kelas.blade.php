@extends('layouts.app')
@section('judul','Capaian CPMK Kelas')
@section('konten')
<h3>{{ $kelas->mataKuliah?->nama }}</h3>
<table class="w-full text-sm"><thead><tr><th>Mahasiswa</th>@foreach($cpmkList as $c)<th>{{ $c->kode }}</th>@endforeach</tr></thead><tbody>
@foreach($matriks as $baris)
<tr><td>{{ $baris['mahasiswa']->nama ?? $baris['mahasiswa']->nim }}</td>
@foreach($cpmkList as $c)
<td>{{ $baris['nilai'][$c->id]?->nilai }} {{ $baris['nilai'][$c->id]?->skala }}</td>
@endforeach
</tr>
@endforeach
</tbody></table>
@foreach($cpmkList as $c)
<p>{{ $c->kode }}: rata {{ $statistik[$c->id]['rata'] }}, lulus {{ $statistik[$c->id]['persen_lulus'] }}%</p>
@endforeach
@endsection
