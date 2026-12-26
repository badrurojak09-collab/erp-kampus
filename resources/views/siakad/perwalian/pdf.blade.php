<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Perwalian</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { margin-bottom: 12px; }
        .card { border: 1px solid #cbd5e1; padding: 10px; margin-bottom: 10px; }
        .label { font-weight: bold; }
    </style>
</head>
<body>
    <h1>Catatan Perwalian</h1>
    <div class="meta">
        <p><span class="label">Nama:</span> {{ $mahasiswa->nama }}</p>
        <p><span class="label">NIM:</span> {{ $mahasiswa->nim }}</p>
        <p><span class="label">Prodi:</span> {{ $mahasiswa->prodi?->nama }}</p>
        <p><span class="label">Dosen Wali:</span> {{ $mahasiswa->dosenWali?->nama }}</p>
        <p><span class="label">IPK:</span> {{ $ringkasan['ipk'] ?? '-' }} &middot; <span class="label">SKS:</span> {{ $ringkasan['sks'] }}</p>
    </div>

    @foreach ($catatan as $item)
        <div class="card">
            <p><span class="label">{{ $item->judul }}</span></p>
            <p>{{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->label_jenis }} &middot; {{ $item->label_status }}</p>
            <p>{{ $item->isi }}</p>
            @if ($item->tindak_lanjut)
                <p><span class="label">Tindak lanjut:</span> {{ $item->tindak_lanjut }}</p>
            @endif
            @if ($item->is_pertemuan)
                <p><span class="label">Pertemuan:</span> {{ $item->mahasiswa_hadir ? 'Hadir' : 'Tidak hadir' }}</p>
                @if ($item->hasil_pertemuan)
                    <p><span class="label">Hasil:</span> {{ $item->hasil_pertemuan }}</p>
                @endif
            @endif
            @if ($item->tanggapan_mahasiswa)
                <p><span class="label">Tanggapan mahasiswa:</span> {{ $item->tanggapan_mahasiswa }}</p>
            @endif
        </div>
    @endforeach
</body>
</html>
