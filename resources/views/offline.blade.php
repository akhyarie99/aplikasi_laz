<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Offline - LAZ Al Azhar Cilacap</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f0f9ff;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            text-align: center;
        }
        .card {
            background: #ffffff;
            border-radius: 24px;
            padding: 32px 24px;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(29, 78, 216, 0.1);
            border: 1px solid #dbeafe;
        }
        h1 { font-size: 20px; margin: 12px 0 8px; color: #1e3a8a; }
        p { font-size: 14px; color: #475569; line-height: 1.5; margin-bottom: 20px; }
        button {
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="card">
        <img src="/icons/icon-192.png" alt="LAZ Al Azhar Cilacap" width="64" height="64" style="border-radius: 14px;">
        <h1>Anda Sedang Offline</h1>
        <p>Koneksi internet sedang terputus. Silakan periksa jaringan Anda lalu coba muat ulang halaman.</p>
        <button onclick="window.location.reload()">Muat Ulang</button>
    </div>
</body>
</html>
