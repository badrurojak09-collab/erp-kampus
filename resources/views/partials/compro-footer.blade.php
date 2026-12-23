<footer id="kontak" class="scroll-mt-20 border-t" style="border-color: var(--tema-garis); background-color: var(--tema-utama-gelap); color: #f6f1e7;">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-16">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="flex items-center gap-3.5">
                    @if ($sistem->logo_url)
                        <img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_institusi }}"
                             class="h-12 w-12 rounded-xl bg-white object-contain p-1.5">
                    @else
                        <span class="font-editorial flex h-12 w-12 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-base font-bold tracking-wider text-white">
                            {{ $sistem->inisial }}
                        </span>
                    @endif
                    <div>
                        <p class="font-editorial text-lg font-bold leading-tight text-white">{{ $sistem->nama_institusi }}</p>
                        <p class="text-xs uppercase tracking-[0.16em] text-white/70">{{ $sistem->label_jenis }}</p>
                    </div>
                </div>

                <p class="mt-5 max-w-md text-sm leading-relaxed text-white/75">
                    {{ trim((string) $cms->footer_deskripsi) !== '' ? $cms->footer_deskripsi : $sistem->tagline_tampil }}
                </p>

                @if ($sistem->sosial_media_tampil !== [])
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach ($sistem->sosial_media_tampil as $label => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-white/20 bg-white/5 px-3 py-1.5 text-xs font-medium text-white/90 transition-colors hover:border-white/45 hover:bg-white/15">
                                <span>{{ $label }}</span>
                                <svg viewBox="0 0 16 16" fill="currentColor" class="h-3 w-3 opacity-70" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M4.22 11.78a.75.75 0 0 1 0-1.06L9.44 5.5H5.75a.75.75 0 0 1 0-1.5h5.5a.75.75 0 0 1 .75.75v5.5a.75.75 0 0 1-1.5 0V6.56l-5.22 5.22a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/>
                                </svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-emas);">Tautan Cepat</h2>
                <ul class="mt-5 space-y-2.5 text-sm">
                    @foreach ($cms->quick_links_tampil as $tautan)
                        <li>
                            <a href="{{ $tautan['url'] }}" class="text-white/80 transition-colors hover:text-white hover:underline hover:underline-offset-4">
                                {{ $tautan['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-4">
                <h2 class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-emas);">Kontak Resmi</h2>
                <dl class="mt-5 space-y-4 text-sm text-white/80">
                    <div>
                        <dt class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-white/55">Alamat Kampus</dt>
                        <dd class="mt-1 leading-relaxed">{{ $sistem->alamat ?: 'Alamat belum diatur.' }}</dd>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <dt class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-white/55">Telepon</dt>
                            <dd class="mt-1">
                                @if ($sistem->telepon)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $sistem->telepon) }}" class="hover:text-white">{{ $sistem->telepon }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-white/55">Email</dt>
                            <dd class="mt-1 break-all">
                                @if ($sistem->email)
                                    <a href="mailto:{{ $sistem->email }}" class="hover:text-white">{{ $sistem->email }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                    </div>
                </dl>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-start justify-between gap-3 border-t border-white/15 pt-6 text-xs text-white/60 sm:flex-row sm:items-center">
            <p>{{ $cms->teksFooterCopyright($sistem) }}</p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('pmb.publik.create') }}" class="hover:text-white">Pendaftaran PMB</a>
                <a href="{{ route('opac.index') }}" class="hover:text-white">OPAC</a>
                <a href="{{ route('login') }}" class="hover:text-white">Masuk</a>
            </div>
        </div>
    </div>
</footer>
