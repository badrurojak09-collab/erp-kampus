@extends('layouts.app')
@section('judul','Form CPMK')
@section('konten')
<form method="POST" action="{{ $item->id ? route('obe.cpmk.update',$item) : route('obe.cpmk.store') }}">
@csrf @if($item->id) @method('PUT') @endif
<select name="mata_kuliah_id">@foreach($daftarMk as $mk)<option value="{{ $mk->id }}" @selected(($item->mata_kuliah_id ?? $mataKuliahId)==$mk->id)>{{ $mk->kode }}</option>@endforeach</select>
<input name="kode" value="{{ $item->kode }}" placeholder="kode">
<textarea name="deskripsi">{{ $item->deskripsi }}</textarea>
<input name="urutan" value="{{ $item->urutan }}" type="number">
<button type="submit" class="rounded bg-indigo-600 px-3 py-2 text-white">Simpan</button>
</form>
@if($item->id)
<h3 class="mt-4 font-semibold">Sub-CPMK</h3>
<form method="POST" action="{{ route('obe.cpmk.sub.store',$item) }}">@csrf
<input name="kode" placeholder="kode"><input name="deskripsi" placeholder="deskripsi"><button type="submit">Tambah</button>
</form>
@foreach($item->subCpmk as $sub)
<div>{{ $sub->kode }} {{ $sub->deskripsi }}
<form method="POST" action="{{ route('obe.cpmk.sub.destroy',$sub) }}" style="display:inline">@csrf @method('DELETE')<button type="submit">Hapus</button></form>
<form method="POST" action="{{ route('obe.cpmk.indikator.store',$sub) }}">@csrf
<input name="kode" placeholder="kode indikator"><input name="deskripsi" placeholder="deskripsi"><button type="submit">Tambah Indikator</button>
</form>
@foreach($sub->indikator as $ind)
<div class="ml-4">{{ $ind->kode }} {{ $ind->deskripsi }}
<form method="POST" action="{{ route('obe.cpmk.indikator.destroy',$ind) }}" style="display:inline">@csrf @method('DELETE')<button type="submit">Hapus</button></form>
</div>
@endforeach
</div>
@endforeach
@endif
@endsection
