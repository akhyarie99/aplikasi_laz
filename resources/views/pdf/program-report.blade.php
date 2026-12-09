<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan Program LAZ Al Azhar Cilacap</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 18px;
        }
        .kop {
            border-bottom: 3px solid #047857;
            padding-bottom: 10px;
            margin-bottom: 14px;
            text-align: center;
        }
        .kop h1 {
            margin: 0;
            font-size: 16px;
            color: #047857;
        }
        .kop p {
            margin: 2px 0;
            font-size: 10px;
            color: #475569;
        }
        .report-title {
            text-align: center;
            margin-bottom: 14px;
        }
        .report-title h2 {
            margin: 0;
            font-size: 13px;
            text-transform: uppercase;
        }
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-grid td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            background: #f8fafc;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.data th {
            background: #047857;
            color: #ffffff;
            padding: 6px 5px;
            text-align: left;
            font-size: 9px;
        }
        table.data td {
            border-bottom: 1px solid #e2e8f0;
            padding: 5px;
            font-size: 9px;
        }
        .text-right {
            text-align: right;
        }
        .grand-row td {
            background: #ecfdf5;
            font-weight: bold;
            border-top: 2px solid #047857;
            border-bottom: 2px solid #047857;
        }
        .signatures {
            width: 100%;
            margin-top: 24px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sign-space {
            height: 55px;
        }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ strtoupper(\App\Models\Setting::getValue('institution_name', 'LAZ AL AZHAR PERWAKILAN CILACAP')) }}</h1>
        <p>{{ \App\Models\Setting::getValue('institution_tagline', 'Lembaga Amil Zakat Nasional — Amanah, Profesional, Transparan') }}</p>
        <p>Laporan Penghimpunan &amp; Penyaluran Dana ZISWAF Terpisah per Program (PSAK 109)</p>
    </div>

    <div class="report-title">
        <h2>Laporan Keuangan Program Donasi</h2>
        <div>Periode: {{ $report['filters']['start_date'] }} s.d. {{ $report['filters']['end_date'] }} | Kanal: {{ strtoupper($report['filters']['channel']) }}</div>
    </div>

    <table class="summary-grid">
        <tr>
            <td><strong>Total Bruto:</strong> Rp {{ number_format($report['summary']['gross_total'], 0, ',', '.') }}</td>
            <td><strong>Total MDR:</strong> Rp {{ number_format($report['summary']['mdr_total'], 0, ',', '.') }}</td>
            <td><strong>Total Neto:</strong> Rp {{ number_format($report['summary']['net_total'], 0, ',', '.') }}</td>
            <td><strong>Transaksi / Donatur Unik:</strong> {{ $report['summary']['transaction_count'] }} / {{ $report['summary']['unique_donor_count'] }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Program</th>
                <th>Kategori</th>
                <th class="text-right">Trx</th>
                <th class="text-right">Bruto (Rp)</th>
                <th class="text-right">MDR (Rp)</th>
                <th class="text-right">Neto (Rp)</th>
                <th class="text-right">Target (Rp)</th>
                <th class="text-right">Capaian</th>
                <th class="text-right">Penyaluran (Rp)</th>
                <th class="text-right">Sisa Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['programs'] as $row)
            <tr>
                <td>{{ $row['code'] }}</td>
                <td>{{ $row['title'] }}</td>
                <td>{{ $row['category_name'] }}</td>
                <td class="text-right">{{ $row['transaction_count'] }}</td>
                <td class="text-right">{{ number_format($row['gross_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($row['admin_fee'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($row['net_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($row['target_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ $row['achievement_percent'] }}%</td>
                <td class="text-right">{{ number_format($row['disbursed_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($row['remaining_balance'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr class="grand-row">
                <td colspan="3">TOTAL KESELURUHAN (GRAND TOTAL)</td>
                <td class="text-right">{{ $report['grand_total']['transaction_count'] }}</td>
                <td class="text-right">{{ number_format($report['grand_total']['gross_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($report['grand_total']['admin_fee'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($report['grand_total']['net_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($report['grand_total']['target_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ $report['grand_total']['achievement_percent'] }}%</td>
                <td class="text-right">{{ number_format($report['grand_total']['disbursed_amount'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($report['grand_total']['remaining_balance'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div><strong>Kepala Perwakilan LAZ Al Azhar Cilacap</strong></div>
                <div class="sign-space"></div>
                <div>( ........................................ )</div>
            </td>
            <td>
                <div>Cilacap, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                <div><strong>Admin Keuangan</strong></div>
                <div class="sign-space"></div>
                <div>( ........................................ )</div>
            </td>
        </tr>
    </table>
</body>
</html>
