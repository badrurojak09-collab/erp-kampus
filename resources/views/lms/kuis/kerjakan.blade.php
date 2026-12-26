@extends('layouts.app')

@section('judul', 'Kerjakan Kuis')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kuis->judul }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Sisa waktu: <span id="timer" class="font-semibold text-rose-700"></span></p>
                </div>
                <form method="POST" action="{{ route('lms.kuis.selesai', [$kuis, $percobaan]) }}" id="form-selesai">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Selesai
                    </button>
                </form>
            </div>
        </div>

        <div id="soal-container" class="space-y-4">
            @foreach ($soalList as $soal)
                @php
                    $jawaban = $jawabanMap->get($soal->id);
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" data-soal="{{ $soal->id }}">
                    <p class="font-medium text-slate-900">{{ $loop->iteration }}. {{ $soal->pertanyaan }}</p>
                    <p class="mt-1 text-xs text-slate-500">Bobot {{ $soal->bobot }}</p>

                    @if ($soal->jenis === 'pg')
                        <div class="mt-3 space-y-2">
                            @foreach ($soal->pilihan as $p)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="pilihan_{{ $soal->id }}" value="{{ $p->id }}"
                                           @checked($jawaban?->pilihan_id === $p->id)
                                           onchange="simpanJawaban({{ $soal->id }}, {{ $p->id }}, null)">
                                    {{ $p->teks }}
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-3">
                            <input type="text" value="{{ $jawaban?->jawaban }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                   onblur="simpanJawaban({{ $soal->id }}, null, this.value)">
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <script>
        const batas = new Date('{{ $percobaan->batas_at->toIso8601String() }}').getTime();
        const timerEl = document.getElementById('timer');
        function updateTimer() {
            const sisa = Math.max(0, Math.floor((batas - Date.now()) / 1000));
            const m = Math.floor(sisa / 60);
            const s = sisa % 60;
            timerEl.textContent = m + ':' + String(s).padStart(2, '0');
            if (sisa <= 0) {
                document.getElementById('form-selesai').submit();
            }
        }
        setInterval(updateTimer, 1000);
        updateTimer();

        function simpanJawaban(soalId, pilihanId, jawaban) {
            fetch('{{ route('lms.kuis.jawab', [$kuis, $percobaan]) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    soal_id: soalId,
                    pilihan_id: pilihanId,
                    jawaban: jawaban,
                }),
            });
        }
    </script>
@endsection
