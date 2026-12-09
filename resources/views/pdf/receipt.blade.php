<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Kwitansi {{ $transaction->invoice_number }}</title>
    @php
        $b = $branding ?? [
            'brand_name' => \App\Models\Setting::getValue('brand_name', 'LAZ Al Azhar'),
            'brand_subtitle' => \App\Models\Setting::getValue('brand_subtitle', 'Perwakilan Cilacap'),
            'institution_name' => \App\Models\Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap'),
            'tagline' => \App\Models\Setting::getValue('institution_tagline', 'Berbagi Kebaikan Menebar Manfaat'),
            'address' => \App\Models\Setting::getValue('institution_address', 'Kabupaten Cilacap, Provinsi Jawa Tengah'),
            'phone' => \App\Models\Setting::getValue('institution_phone', ''),
            'email' => \App\Models\Setting::getValue('institution_email', ''),
            'leader_name' => \App\Models\Setting::getValue('institution_leader_name', 'Petugas / Sistem Otomatis'),
            'legal_npwp' => \App\Models\Setting::getValue('legal_npwp', ''),
            'legal_sk_baznas' => \App\Models\Setting::getValue('legal_sk_baznas', ''),
            'logo_data_uri' => null,
            'stamp_data_uri' => null,
            'receipt_bank_info' => '',
            'has_zakat' => false,
            'qr_data_uri' => null,
        ];
    @endphp
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.5;
            margin: 24px;
        }
        .header {
            border-bottom: 3px solid #1d4ed8;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 68px;
            padding-right: 12px;
        }
        .logo-img {
            width: 58px;
            height: 58px;
            object-fit: contain;
            border-radius: 8px;
        }
        .org-name {
            font-size: 17px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0;
        }
        .org-brand-sub {
            font-size: 11px;
            font-weight: bold;
            color: #2563eb;
            margin: 1px 0 0 0;
        }
        .org-sub {
            font-size: 10.5px;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .badge {
            display: inline-block;
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 10.5px;
        }
        .title-box {
            text-align: center;
            margin: 14px 0;
        }
        .title-box h2 {
            margin: 0;
            font-size: 15.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0f172a;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table td {
            padding: 4px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 170px;
            color: #475569;
            font-weight: bold;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .items-table th {
            background: #1d4ed8;
            color: #ffffff;
            text-align: left;
            padding: 8px;
            font-size: 11px;
        }
        .items-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 8px;
        }
        .text-right {
            text-align: right;
        }
        .total-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #1d4ed8;
            padding: 12px;
            margin-bottom: 16px;
        }
        .terbilang {
            font-style: italic;
            color: #334155;
            margin-top: 4px;
        }
        .prayer-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 10px 12px;
            border-radius: 4px;
            margin-bottom: 16px;
        }
        .footer-table {
            margin-top: 22px;
            width: 100%;
            border-collapse: collapse;
        }
        .footer-table td {
            vertical-align: top;
        }
        .stamp-img {
            max-height: 54px;
            max-width: 130px;
            object-fit: contain;
        }
        .note {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 22px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @if(!empty($b['logo_data_uri']))
                <td class="logo-cell">
                    <img src="{{ $b['logo_data_uri'] }}" alt="Logo" class="logo-img">
                </td>
                @endif
                <td>
                    <p class="org-name">{{ strtoupper($b['institution_name']) }}</p>
                    @if(!empty($b['brand_subtitle']))
                    <p class="org-brand-sub">{{ $b['brand_name'] }} — {{ $b['brand_subtitle'] }}</p>
                    @endif
                    <p class="org-sub">{{ $b['tagline'] }}</p>
                    <p class="org-sub">
                        {{ $b['address'] }}
                        @if(!empty($b['phone'])) • Telp/WA: {{ $b['phone'] }} @endif
                        @if(!empty($b['email'])) • {{ $b['email'] }} @endif
                    </p>
                </td>
                <td class="text-right" style="vertical-align: top; width: 140px;">
                    <span class="badge">LUNAS / TERVERIFIKASI</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="title-box">
        <h2>{{ !empty($b['has_zakat']) ? 'Bukti Setor Zakat (BSZ) / E-Kwitansi Resmi' : 'Bukti Setor ZISWAF / E-Kwitansi Resmi' }}</h2>
        <div>No. Invoice: <strong>{{ $transaction->invoice_number }}</strong></div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Tanggal Pembayaran</td>
            <td>: {{ $transaction->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Donatur / Muzakki</td>
            <td>: {{ $transaction->donor->name }} @if($transaction->is_anonymous) <em>(Tampil Publik: Hamba Allah)</em> @endif</td>
        </tr>
        <tr>
            <td class="meta-label">Nomor WhatsApp</td>
            <td>: {{ $transaction->donor->phone_whatsapp }}</td>
        </tr>
        @if(!empty($transaction->donor->npwp) || !empty($transaction->donor->nik))
        <tr>
            <td class="meta-label">NPWP / NIK Muzakki</td>
            <td>: {{ trim(($transaction->donor->npwp ? 'NPWP: ' . $transaction->donor->npwp : '') . ($transaction->donor->nik ? ' • NIK: ' . $transaction->donor->nik : ''), ' •') }}</td>
        </tr>
        @endif
        @if(!empty($transaction->donor->address))
        <tr>
            <td class="meta-label">Alamat</td>
            <td>: {{ $transaction->donor->address }}</td>
        </tr>
        @endif
        <tr>
            <td class="meta-label">Metode Pembayaran</td>
            <td>: {{ strtoupper($transaction->payment_type) }} — {{ strtoupper($transaction->payment_channel) }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Program Donasi</th>
                <th>Kategori Akad (PSAK 109)</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $item)
            <tr>
                <td>{{ $item->program->code }}</td>
                <td>{{ $item->program->title }}</td>
                <td>{{ $item->program->category?->name ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-box">
        <div><strong>Total Donasi Diterima:</strong> <span style="font-size: 15px; color: #1d4ed8; font-weight: bold;">Rp {{ number_format($transaction->gross_amount, 0, ',', '.') }}</span></div>
        <div class="terbilang">Terbilang: {{ $terbilang }}</div>
    </div>

    @php
        $prayers = $transaction->items->pluck('prayer_message')->filter()->implode(' | ');
    @endphp
    @if($prayers !== '')
    <div class="prayer-box">
        <strong>Doa / Pesan Donatur:</strong><br>
        "{{ $prayers }}"
    </div>
    @endif

    <table class="footer-table">
        <tr>
            <td style="width: 54%; font-size: 11px; color: #334155; padding-right: 12px;">
                <p style="margin-top: 0;"><strong>Doa Penerimaan ZISWAF:</strong></p>
                <p><em>"Ajarakallahu fiimaa a'thaita wa baaraka fiimaa abqaita wa ja'alahu laka thahuuraa."</em></p>
                <p>Semoga Allah memberikan pahala atas apa yang telah Anda berikan, memberkahi harta yang tersisa, dan menjadikannya penyuci bagi Anda. Aamiin.</p>
                @if(!empty($b['receipt_bank_info']))
                <p style="margin-top: 8px; font-size: 10px; color: #475569;">
                    <strong>Rekening Resmi:</strong><br>
                    {!! nl2br(e($b['receipt_bank_info'])) !!}
                </p>
                @endif
            </td>
            <td style="width: 28%; text-align: center;">
                <div>{{ ($transaction->paid_at ?? now())->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                <div><strong>{{ $b['institution_name'] }}</strong></div>
                <div style="height: 56px; margin: 4px 0;">
                    @if(!empty($b['stamp_data_uri']))
                    <img src="{{ $b['stamp_data_uri'] }}" alt="Stempel" class="stamp-img">
                    @endif
                </div>
                <div style="border-top: 1px solid #334155; padding-top: 4px;">{{ $b['leader_name'] ?: 'Petugas / Sistem Otomatis' }}</div>
            </td>
            <td style="width: 18%; text-align: right;">
                @if(!empty($b['qr_data_uri']))
                <img src="{{ $b['qr_data_uri'] }}" alt="QR Verifikasi" style="width: 68px; height: 68px; border: 1px solid #cbd5e1; padding: 3px; background: #fff;">
                <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">Scan QR Verifikasi</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="note">
        Dokumen ini diterbitkan secara elektronik oleh sistem resmi <strong>{{ $b['institution_name'] }}</strong> dan sah tanpa tanda tangan basah.
        @if(!empty($b['has_zakat']))
            <br>Bukti Setor Zakat (BSZ) ini diterbitkan sesuai ketentuan UU No. 23 Tahun 2011 tentang Pengelolaan Zakat &amp; PP No. 60 Tahun 2010.
        @endif
        @if(!empty($b['legal_sk_baznas']) || !empty($b['legal_npwp']))
            <br>{{ trim(($b['legal_sk_baznas'] ?? '') . ' • ' . ($b['legal_npwp'] ?? ''), ' •') }}
        @endif
    </div>
</body>
</html>
