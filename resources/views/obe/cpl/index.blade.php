@extends('layouts.app')
@section('judul','CPL')
@section('konten')
<a href="{{ route('obe.cpl.create') }}" class="rounded bg-indigo-600 px-3 py-2 text-sm text-white">Tambah CPL</a>
<table class="w-full text-sm mt-3"><tbody>
@foreach($daftar as $item)<tr><td>{{ $item->kode }} {{ $item->kategori }}</td><td>{{ $item->prodi?->nama }}</td><td><a href="{{ route('obe.cpl.edit',$item) }}">Ubah</a> <a href="{{ route('obe.cpl.matriks',$item) }}">Matriks</a></td></tr>@endforeach
</tbody></table>
{{ $daftar->links() }}
@endsection
