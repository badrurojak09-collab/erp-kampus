@php
    $items = $items ?? collect();
    $perpus = $perpus ?? [];
    $primer = $primer ?? '#234B39';
    $gelap = $gelap ?? '#153024';
    $garis = $garis ?? '#C5D9CA';
@endphp

    @if ($items->isEmpty())
        <div class="kosong">
            Tidak ada eksemplar yang sesuai dengan filter label QR ini.
        </div>
    @else
        <table class="grid-label">
            @foreach ($barisList as $baris)
                <tr>
                    @foreach ($baris as $item)
                        @php
                            $eksemplar = $item['eksemplar'];
                            $buku = $eksemplar->buku;
                            $judulRingkas = mb_strimwidth((string) ($buku?->judul ?? '-'), 0, 52, '...');
                            $rak = trim((string) ($eksemplar->lokasi_rak ?: ($buku?->lokasi_rak ?: '-')));
                            $rakLabel = $rak !== '-' && stripos($rak, 'rak ') === 0 ? $rak : 'Rak: '.$rak;
                            $namaAsli = (string) $perpus['nama_perpustakaan'];
                            $kataNama = preg_split('/\s+/u', mb_strtoupper($namaAsli)) ?: [];
                            $namaPerpusRingkas = implode(' ', $kataNama);
                            if (mb_strlen($namaPerpusRingkas) > 30) {
                                $namaPerpusRingkas = implode(' ', array_slice($kataNama, 0, 2));
                            }
                            if (mb_strlen($namaPerpusRingkas) > 30) {
                                $namaPerpusRingkas = $kataNama[0] ?? 'PERPUSTAKAAN';
                            }
                            if (mb_strlen($namaPerpusRingkas) > 30) {
                                $namaPerpusRingkas = 'PERPUSTAKAAN';
                            }
                            if ($namaPerpusRingkas === '') {
                                $namaPerpusRingkas = 'PERPUSTAKAAN';
                            }
                        @endphp
                        <td class="sel-label">
                            <div class="kartu-label">
                                <div class="kartu-kepala">{{ $namaPerpusRingkas }}</div>
                                <table class="kartu-isi">
                                    <tr>
                                        <td class="kolom-qr">
                                            <div class="bingkai-qr">
                                                @if (! empty($item['qr']))
                                                    <img src="{{ $item['qr'] }}" alt="QR {{ $eksemplar->kode_inventaris }}">
                                                @else
                                                    <div style="width:30mm;height:30mm;line-height:30mm;font-size:6pt;color:#6b6559;">QR</div>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="kolom-teks">
                                            <p class="label-kode">{{ $eksemplar->kode_inventaris }}</p>
                                            <p class="label-judul">{{ $judulRingkas }}</p>
                                            <span class="label-rak">{{ $rakLabel }}</span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    @endforeach
                    @for ($sisa = $baris->count(); $sisa < $kolom; $sisa++)
                        <td class="sel-label"></td>
                    @endfor
                </tr>
            @endforeach
        </table>

        <p class="catatan-potong">Gunting mengikuti garis putus-putus. Ukuran kertas A4 portrait (3 kolom per baris).</p>
    @endif
