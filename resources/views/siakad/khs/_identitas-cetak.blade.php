<div style="margin:6px 0 8px;padding:7px 10px;border:0.9px solid var(--aksen-garis);background:var(--krem)">
    <p style="margin:0;font-size:12pt;font-weight:bold;color:var(--tinta)">{{ $mahasiswa->nama }}</p>
    <p style="margin:1px 0 0;font-size:8.8pt;color:#4b463d">
        {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }} ({{ $mahasiswa->prodi?->jenjang }})
        @if ($mahasiswa->prodi?->fakultas) &middot; {{ $mahasiswa->prodi->fakultas->nama }} @endif
        &middot; Angkatan {{ $mahasiswa->angkatan }}
    </p>
</div>

<table class="tabel-identitas">
    <tr>
        <td class="label" style="width:22%">IPK</td>
        <td class="titik">:</td>
        <td style="width:28%"><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td>
        <td class="label" style="width:18%">SKS Lulus</td>
        <td class="titik">:</td>
        <td><strong>{{ $sksLulus }}</strong></td>
    </tr>
    <tr>
        <td class="label">Predikat</td>
        <td class="titik">:</td>
        <td><strong>{{ $predikat ?? '-' }}</strong></td>
        <td class="label">Semester</td>
        <td class="titik">:</td>
        <td>{{ is_array($rekap ?? null) ? count($rekap) : 0 }} semester</td>
    </tr>
</table>
