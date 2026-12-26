@extends('layouts.app')
@section('judul','Capaian OBE Saya')
@section('konten')
<table class="w-full text-sm"><tbody>
@foreach($capaian as $row)
<tr><td>{{ $row['cpl']->kode }}</td><td>{{ $row['nilai'] }}</td><td>{{ $row['skala'] }}</td></tr>
@endforeach
</tbody></table>
@endsection
