@include('master.partials.kesalahan-validasi')

<div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-medium text-slate-500">Nama templat</label>
        <input name="nama" type="text" maxlength="150" required placeholder="contoh: Standar Mutu Kampus 2027" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-500">Jenis</label>
        <select name="jenis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="standar">Standar Mutu + Indikator</option>
            <option value="checklist">Butir Checklist AMI</option>
        </select>
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-500">Versi</label>
        <input name="versi" type="text" maxlength="20" placeholder="2027.1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-500">Tanggal berlaku</label>
        <input name="tanggal_berlaku" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-slate-500">Sumber</label>
        <input name="sumber" type="text" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-medium text-slate-500">Catatan aturan / dasar hukum</label>
        <textarea name="catatan_aturan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
    </div>
</div>
<button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan sebagai Templat</button>
