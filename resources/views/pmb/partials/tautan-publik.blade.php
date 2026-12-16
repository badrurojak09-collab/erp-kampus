@php $urlPmbPublik = route('pmb.publik.create'); @endphp
<div class="rounded-2xl border border-indigo-200 bg-indigo-50 p-4">
    <p class="text-sm font-semibold text-indigo-900">Tautan Pendaftaran PMB Publik</p>
    <p class="mt-1 text-xs text-indigo-700">Bagikan tautan ini kepada calon mahasiswa. Halaman ini dapat dibuka tanpa login.</p>
    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
        <input id="url-pmb-publik-{{ $idUnik ?? 'utama' }}" type="text" readonly value="{{ $urlPmbPublik }}"
               onclick="this.select()"
               class="min-w-0 flex-1 rounded-lg border border-indigo-200 bg-white px-3 py-2 font-mono text-xs text-slate-700">
        <button type="button"
                onclick="(function(btn){var input=document.getElementById('url-pmb-publik-{{ $idUnik ?? 'utama' }}');var teks=input.value;var selesai=function(){var lama=btn.textContent;btn.textContent='Tersalin';setTimeout(function(){btn.textContent=lama;},1500);};if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(teks).then(selesai,function(){input.select();document.execCommand('copy');selesai();});}else{input.select();document.execCommand('copy');selesai();}})(this)"
                class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Salin URL
        </button>
        <a href="{{ $urlPmbPublik }}" target="_blank" rel="noopener"
           class="shrink-0 rounded-lg border border-indigo-300 bg-white px-4 py-2 text-center text-sm font-medium text-indigo-700 hover:bg-indigo-100">
            Buka
        </a>
    </div>
</div>
