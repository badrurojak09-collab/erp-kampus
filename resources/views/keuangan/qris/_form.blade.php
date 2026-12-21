{{-- Partial isi pengaturan QRIS. Dipakai di Pengaturan Sistem dan halaman Pengaturan QRIS. --}}
<div class="space-y-4">
    <div class="flex flex-wrap items-start gap-4">
        @if ($qris['gambar_url'])
            <img src="{{ $qris['gambar_url'] }}" alt="Gambar QRIS" class="h-36 w-36 rounded-xl border border-slate-200 bg-white object-contain p-1">
        @else
            <div class="flex h-36 w-36 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 text-center text-xs text-slate-500">
                Belum ada gambar QRIS
            </div>
        @endif
        <div class="min-w-0 flex-1 space-y-2">
            <label for="qris_gambar" class="block text-sm font-medium text-slate-700">Gambar QR Code QRIS</label>
            <input id="qris_gambar" name="qris_gambar" type="file" accept=".png,.jpg,.jpeg"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="text-xs text-slate-500">PNG atau JPG, maksimal 2 MB. Disimpan di <code>public/uploads/qris</code>.</p>
            @if ($qris['gambar'])
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="hapus_qris_gambar" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700">
                    Hapus gambar QRIS
                </label>
            @endif
            @error('qris_gambar')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="qris_nama_merchant" class="mb-1 block text-sm font-medium text-slate-700">Nama Merchant / Pemilik Rekening</label>
            <input id="qris_nama_merchant" name="qris_nama_merchant" type="text" maxlength="150"
                   value="{{ old('qris_nama_merchant', $qris['nama_merchant']) }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('qris_nama_merchant')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="qris_nmid" class="mb-1 block text-sm font-medium text-slate-700">NMID (opsional)</label>
            <input id="qris_nmid" name="qris_nmid" type="text" maxlength="50"
                   value="{{ old('qris_nmid', $qris['nmid']) }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
            @error('qris_nmid')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="qris_catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan Pembayaran</label>
            <textarea id="qris_catatan" name="qris_catatan" rows="2" maxlength="500"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('qris_catatan', $qris['catatan']) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Contoh: "cantumkan NIM dan nominal unik di berita pembayaran".</p>
            @error('qris_catatan')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="qris_batas_jam" class="mb-1 block text-sm font-medium text-slate-700">Batas Waktu Pembayaran (jam)</label>
            <input id="qris_batas_jam" name="qris_batas_jam" type="number" min="1" max="168"
                   value="{{ old('qris_batas_jam', $qris['batas_jam']) }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">Default 24 jam sejak mahasiswa memilih bayar QRIS.</p>
            @error('qris_batas_jam')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="qris_aktif" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700"
                       @checked(old('qris_aktif', $qris['aktif']))>
                Aktifkan pembayaran QRIS untuk mahasiswa
            </label>
        </div>
    </div>
</div>
