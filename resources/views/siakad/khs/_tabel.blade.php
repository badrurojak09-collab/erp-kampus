@forelse ($rekap as $semester)
    <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm print:break-inside-avoid print:border print:shadow-none">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3 sm:px-5">
            <h3 class="text-sm font-semibold text-slate-900">{{ $semester['tahun_akademik']->label }}</h3>
            <p class="text-xs text-slate-600">
                SKS: {{ $semester['sks'] }} &middot; SKS Lulus: {{ $semester['sks_lulus'] }} &middot;
                IPS: <strong>{{ $semester['ips'] === null ? '-' : number_format($semester['ips'], 2, ',', '.') }}</strong>
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-2">Kode</th>
                        <th class="px-5 py-2">Mata Kuliah</th>
                        <th class="px-5 py-2">SKS</th>
                        <th class="px-5 py-2">Nilai Angka</th>
                        <th class="px-5 py-2">Huruf</th>
                        <th class="px-5 py-2">Bobot</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($semester['items'] as $item)
                        <tr>
                            <td class="px-5 py-2 text-slate-600">{{ $item['mata_kuliah']->kode }}</td>
                            <td class="px-5 py-2">
                                {{ $item['mata_kuliah']->nama }}
                                @if (! empty($item['label_sumber']))
                                    <span class="ml-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800">{{ $item['label_sumber'] }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-2 text-slate-600">{{ $item['sks'] }}</td>
                            <td class="px-5 py-2 text-slate-600">{{ $item['nilai_akhir'] === null ? '-' : number_format($item['nilai_akhir'], 2, ',', '.') }}</td>
                            <td class="px-5 py-2 font-semibold text-slate-800">
                                {{ $item['huruf'] ?? '-' }}
                                @if (! ($item['disahkan'] ?? true))
                                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Belum disahkan</span>
                                @endif
                            </td>
                            <td class="px-5 py-2 text-slate-600">{{ $item['bobot_ipk'] === null ? '-' : number_format($item['bobot_ipk'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 shadow-sm">
        Belum ada nilai dari KRS yang disetujui.
    </div>
@endforelse
