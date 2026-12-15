<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 &middot; Terjadi Kesalahan</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f1f5f9; color: #0f172a; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .kotak { max-width: 32rem; padding: 2.5rem; text-align: center; }
        .kode { font-size: 4.5rem; font-weight: 800; color: #e11d48; line-height: 1; }
        h1 { margin: 1rem 0 .5rem; font-size: 1.5rem; }
        p { margin: 0 0 1.5rem; color: #64748b; line-height: 1.6; }
        a { display: inline-block; padding: .625rem 1.25rem; border-radius: .5rem; background: #4f46e5; color: #fff; text-decoration: none; font-weight: 600; font-size: .875rem; }
    </style>
</head>
<body>
    <div class="kotak">
        <div class="kode">500</div>
        <h1>Terjadi Kesalahan</h1>
        <p>Maaf, server mengalami gangguan saat memproses permintaan Anda. Coba beberapa saat lagi.</p>
        <a href="{{ url('/') }}">Kembali ke Dasbor</a>
    </div>
</body>
</html>
