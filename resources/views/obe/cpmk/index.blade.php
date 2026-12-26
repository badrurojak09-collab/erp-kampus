@extends('layouts.app')
@section('judul','CPMK')
@section('konten')
<form method="GET" action="{{ route('obe.cpmk.index') }}">
<select name="mata_kuliah_id"><option value="">Semua</option>@foreach($daftarMk as $mk)<option value="{{ $mk->id }}" @selected(request('mata_kuliah_id')==$mk->id)>{{ $mk->kode }}</option>@endforeach</select>
<button type="submit">Filter</button>
</form>
<a href="{{ route('obe.cpmk.create') }}" class="rounded bg-indigo-600 px-3 py-2 text-sm text-white">Tambah CPMK</a>
<table class="w-full text-sm mt-3"><tbody>
@foreach($daftar as $item)
<tr><td>{{ $item->kode }}</td><td>{{ $item->mataKuliah?->kode }}</td><td><a href="{{ route('obe.cpmk.edit',$item) }}">Ubah</a> <a href="{{ route('obe.cpmk.cpl',$item) }}">CPL</a></td></tr>
@endforeach
</tbody></table>
{{ $daftar->links() }}
@endsection
