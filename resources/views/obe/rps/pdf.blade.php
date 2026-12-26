@include('partials.kop')
<h2>RPS {{ $rps->judul }}</h2>
<p>{{ $rps->mataKuliah?->nama ?? $rps->kelas?->mataKuliah?->nama }}</p>
<table border="1" cellpadding="4" cellspacing="0" width="100%">
<tr><th>Minggu</th><th>Materi</th><th>Metode</th><th>Penilaian</th><th>Bobot</th></tr>
@foreach($rps->pertemuan as $p)
<tr><td>{{ $p->minggu }}</td><td>{{ $p->materi }}</td><td>{{ $p->metode }}</td><td>{{ $p->bentuk_penilaian }}</td><td>{{ $p->bobot }}</td></tr>
@endforeach
</table>
<p>Referensi: {{ $rps->referensi }}</p>
