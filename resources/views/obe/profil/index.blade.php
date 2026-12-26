@extends('layouts.app')
@section('judul','Profil Lulusan')
@section('konten')
<div class="space-y-3">
<a href="{{ route('obe.profil.create') }}" class="rounded bg-indigo-600 px-3 py-2 text-sm text-white">Tambah</a>
<table class="w-full text-sm"><tbody>
@foreach($daftar as $item)<tr><td>{{ $item->kode }} {{ $item->nama }}</td><td>{{ $item->prodi?->nama }}</td><td><a href="{{ route('obe.profil.edit',$item) }}">Ubah</a></td></tr>@endforeach
</tbody></table>
{{ $daftar->links() }}
</div>
@endsection
