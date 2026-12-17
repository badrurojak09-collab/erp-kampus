<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 &middot; Halaman Tidak Ditemukan</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; background: #f5efe3; color: #2b2a23; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .kotak { max-width: 32rem; padding: 2.5rem 1.5rem; text-align: center; border: 1px solid #e5dccb; border-radius: 1rem; background: #fffdf8; }
        .kode { font-size: 4.5rem; font-weight: 800; color: #234b39; line-height: 1; }
        h1 { margin: 1rem 0 .5rem; font-size: 1.5rem; color: #1f2a22; }
        p { margin: 0 0 1.5rem; color: #6b6559; line-height: 1.6; }
        a { display: inline-block; padding: .625rem 1.25rem; border-radius: .5rem; background: #234b39; color: #fff; text-decoration: none; font-weight: 600; font-size: .875rem; }
    </style>
</head>
<body>
    <div class="kotak">
        <div class="kode">404</div>
        <h1>Halaman Tidak Ditemukan</h1>
        <p>Halaman yang Anda cari tidak tersedia atau sudah dipindahkan. Periksa kembali alamatnya.</p>
        <a href="{{ url('/') }}">Kembali ke Dasbor</a>
    </div>
</body>
</html>
