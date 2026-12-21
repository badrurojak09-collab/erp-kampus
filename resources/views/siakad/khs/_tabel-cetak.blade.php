@forelse ($rekap as $semester)
    <div style="margin-top:10px; page-break-inside: avoid;">
        <h2 class="bagian-judul" style="margin-bottom:2px">
            {{ $semester['tahun_akademik']->label }}
            <span style="float:right;font-weight:normal;text-transform:none;letter-spacing:0;font-size:8.4pt;color:#6b6559">
                SKS: {{ $semester['sks'] }} &middot; SKS Lulus: {{ $semester['sks_lulus'] }} &middot;
                IPS: <strong>{{ $semester['ips'] === null ? '-' : number_format($semester['ips'], 2, ',', '.') }}</strong>
            </span>
        </h2>
        <table class="tabel-data">
            <thead>
                <tr>
                    <th style="width:13%">Kode</th>
                    <th>Mata Kuliah</th>
                    <th class="tengah" style="width:7%">SKS</th>
                    <th class="kanan" style="width:13%">Nilai Angka</th>
                    <th class="tengah" style="width:11%">Huruf</th>
                    <th class="kanan" style="width:10%">Bobot</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($semester['items'] as $item)
                    <tr>
                        <td class="kode">{{ $item['mata_kuliah']->kode }}</td>
                        <td>
                            {{ $item['mata_kuliah']->nama }}
                            @if (! empty($item['label_sumber']))
                                <span style="font-size:7.4pt;color:var(--aksen-gelap)">[{{ $item['label_sumber'] }}]</span>
                            @endif
                            @if (! ($item['disahkan'] ?? true))
                                <span style="font-size:7.4pt;color:#8a5a00">[Belum disahkan]</span>
                            @endif
                        </td>
                        <td class="tengah">{{ $item['sks'] }}</td>
                        <td class="kanan">{{ $item['nilai_akhir'] === null ? '-' : number_format($item['nilai_akhir'], 2, ',', '.') }}</td>
                        <td class="tengah tebal">{{ $item['huruf'] ?? '-' }}</td>
                        <td class="kanan">{{ $item['bobot_ipk'] === null ? '-' : number_format($item['bobot_ipk'], 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <div class="kotak" style="text-align:center;margin-top:10px">Belum ada nilai dari KRS yang disetujui.</div>
@endforelse
