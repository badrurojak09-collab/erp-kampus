@extends('layouts.app')
@section('judul','RPS')
@section('konten')
<a href="{{ route('obe.rps.create') }}" class="rounded bg-indigo-600 px-3 py-2 text-sm text-white">Tambah RPS</a>
<table class="w-full text-sm mt-3"><tbody>
@foreach($daftar as $item)
<tr><td>{{ $item->judul }}</td><td>{{ $item->mataKuliah?->kode ?? $item->kelas?->mataKuliah?->kode }}</td><td><a href="{{ route('obe.rps.edit',$item) }}">Ubah</a> <a href="{{ route('obe.rps.pdf',$item) }}">PDF</a> <form method="POST" action="{{ route('obe.rps.copy',$item) }}" style="display:inline">@csrf<button>Salin</button></form></td></tr>
@endforeach
</tbody></table>
{{ $daftar->links() }}
@endsection
