<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Digital {{ $transaction->invoice_number }}</title>
    @php
        $b = $branding ?? [];
        $programNames = $transaction->items->map(fn ($i) => $i->program?->title)->filter()->unique()->implode(', ');
        $categoryNames = $transaction->items->map(fn ($i) => $i->program?->category?->name)->filter()->unique()->implode(', ');
        $matchText = strtolower($programNames . ' ' . $categoryNames);

        $checklistItems = $b['checklist_items'] ?? [
            'Zakat Maal', 'Zakat Fitrah', 'Infaq/Sedekah', 'DSKL',
            'Jumat Berkah', 'GOTAAZ', 'Bedah Rumah', 'Mobil Ambulance',
            'Peduli Anak Yatim', 'Wakaf Sumur', 'Wakaf Al Quran',
        ];

        $anyMatched = false;
        $evaluatedChecklist = [];
        foreach ($checklistItems as $itemLabel) {
            $needle = strtolower(trim($itemLabel));
            $words = array_filter(explode('/', str_replace([' ', '-'], '/', $needle)), fn ($w) => strlen($w) >= 3);
            $matched = str_contains($matchText, $needle);
            if (! $matched && count($words) > 0) {
                $matched = collect($words)->contains(fn ($w) => str_contains($matchText, $w) && ! in_array($w, ['zakat', 'wakaf', 'anak'], true));
            }
            if ($matched) {
                $anyMatched = true;
            }
            $evaluatedChecklist[] = ['label' => $itemLabel, 'checked' => $matched];
        }
        $evaluatedChecklist[] = ['label' => 'Lainnya', 'checked' => ! $anyMatched];

        $half = (int) ceil(count($evaluatedChecklist) / 2);
        $leftColItems = array_slice($evaluatedChecklist, 0, $half);
        $rightColItems = array_slice($evaluatedChecklist, $half);

        $cityShort = trim(explode(',', (string) ($b['address'] ?? 'Cilacap'))[0]);
        $cityShort = str_ireplace(['Kabupaten ', 'Kota ', 'Provinsi '], '', $cityShort) ?: 'Cilacap';
        $paidDateStr = ($transaction->paid_at ?? $transaction->created_at ?? now())->timezone('Asia/Jakarta')->translatedFormat('d F Y');
        $prayers = $transaction->items->pluck('prayer_message')->filter()->implode(' | ');
        $recorderName = $transaction->creator?->name ?: ($b['leader_name'] ?? 'Sistem Otomatis');
    @endphp
    <style>
        @page {
            size: a4 landscape;
            margin: 18px 22px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            font-size: 10.5px;
            line-height: 1.4;
            margin: 0;
        }
        .outer-frame {
            border: 3px double #1e3a8a;
            padding: 16px 20px 12px 20px;
        }
        .top-table {
            width: 100%;
            border-collapse: collapse;
        }
        .top-table td {
            vertical-align: top;
        }
        .title-kwitansi {
            font-size: 21px;
            font-weight: bold;
            font-style: italic;
            color: #1e3a8a;
            letter-spacing: 0.6px;
            margin: 0 0 6px 0;
        }
        .brand-wrap {
            text-align: right;
        }
        .brand-inner {
            display: inline-block;
            text-align: left;
        }
        .divider {
            border: 0;
            border-top: 1px dashed #94a3b8;
            margin: 10px 0 12px 0;
        }
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .col-left {
            width: 52%;
            vertical-align: top;
            padding-right: 18px;
        }
        .col-right {
            width: 48%;
            vertical-align: top;
            padding-left: 12px;
        }
        .chk-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px 0;
        }
        .chk-table td {
            width: 50%;
            padding: 2px 4px 2px 0;
            vertical-align: middle;
            font-size: 10px;
        }
        .chk-box {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1.2px solid #1e3a8a;
            text-align: center;
            line-height: 9px;
            font-size: 8.5px;
            font-weight: bold;
            color: #1e3a8a;
            margin-right: 5px;
            vertical-align: middle;
        }
        .amount-row {
            margin: 8px 0 10px 0;
        }
        .rp-label {
            font-size: 14px;
            font-weight: bold;
            color: #1e3a8a;
            margin-right: 8px;
            vertical-align: middle;
        }
        .amount-box {
            display: inline-block;
            background: #dbeafe;
            border: 1.2px solid #1e3a8a;
            padding: 5px 18px;
            min-width: 170px;
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            vertical-align: middle;
        }
        .terbilang-title {
            font-size: 10px;
            color: #475569;
            margin-bottom: 2px;
        }
        .terbilang-val {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 10px;
        }
        .doa-box {
            font-style: italic;
            font-size: 9.8px;
            color: #334155;
            line-height: 1.45;
        }
        .quote-box {
            text-align: right;
            font-size: 9.8px;
            color: #1e293b;
            line-height: 1.45;
            margin-bottom: 12px;
        }
        .date-center {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin: 6px 0 8px 0;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            text-align: center;
        }
        .sign-table td {
            width: 50%;
            vertical-align: top;
            font-size: 10.5px;
        }
        .stamp-area {
            height: 46px;
            margin: 4px 0;
        }
        .stamp-img {
            max-height: 46px;
            max-width: 115px;
            object-fit: contain;
        }
        .recorder {
            text-align: center;
            font-style: italic;
            font-size: 9.5px;
            color: #475569;
            margin-top: 6px;
        }
        .bank-box {
            text-align: center;
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
        }
        .bank-label {
            font-size: 9.5px;
            color: #475569;
            margin-bottom: 2px;
        }
        .bank-main {
            font-size: 13.5px;
            font-weight: bold;
            color: #1e3a8a;
            white-space: pre-line;
        }
        .bottom-bar {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
        }
        .bottom-bar td {
            vertical-align: middle;
            font-size: 9px;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="outer-frame">
    <!-- Top Header -->
    <table class="top-table">
        <tr>
            <td style="width: 60%;">
                <div class="title-kwitansi">KWITANSI DIGITAL</div>
                <div style="font-size: 10px; color: #334155; margin-bottom: 6px;">No. {{ $transaction->invoice_number }}</div>
                <div style="font-size: 11px;">
                    <span style="font-weight: bold;">Telah terima dari:</span>
                    <span style="font-weight: bold; margin-left: 10px;">{{ $transaction->donor->name }}</span>
                    @if($transaction->is_anonymous) <em style="font-size: 9.5px; color: #64748b;">(Tampil Publik: Hamba Allah)</em> @endif
                </div>
                @if(!empty($transaction->donor->npwp) || !empty($transaction->donor->nik) || !empty($transaction->donor->address))
                <div style="font-size: 9.2px; color: #475569; margin-top: 2px;">
                    @if(!empty($transaction->donor->npwp)) NPWP: {{ $transaction->donor->npwp }} @endif
                    @if(!empty($transaction->donor->nik)) @if(!empty($transaction->donor->npwp)) • @endif NIK: {{ $transaction->donor->nik }} @endif
                    @if(!empty($transaction->donor->address)) @if(!empty($transaction->donor->npwp) || !empty($transaction->donor->nik)) • @endif {{ $transaction->donor->address }} @endif
                </div>
                @endif
            </td>
            <td style="width: 40%;" class="brand-wrap">
                <table style="margin-left: auto; border-collapse: collapse;">
                    <tr>
                        @if(!empty($b['logo_data_uri']))
                        <td style="vertical-align: middle; padding-right: 10px;">
                            <img src="{{ $b['logo_data_uri'] }}" alt="Logo" style="width: 46px; height: 46px; object-fit: contain;">
                        </td>
                        @endif
                        <td style="vertical-align: middle; text-align: left;">
                            <div style="font-size: 16px; font-weight: bold; color: #1e3a8a; line-height: 1.1;">{{ $b['brand_name'] ?? 'LAZ Al Azhar' }}</div>
                            <div style="font-size: 9.5px; font-weight: bold; color: #334155;">{{ $b['institution_name'] ?? 'Lembaga Amil Zakat' }}</div>
                            @if(!empty($b['brand_subtitle']))
                            <div style="font-size: 8.8px; color: #475569;">{{ $b['brand_subtitle'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <hr class="divider">

    <!-- Body 2 Columns -->
    <table class="body-table">
        <tr>
            <!-- Left Side -->
            <td class="col-left">
                <div style="margin-bottom: 4px;">
                    <strong>Untuk:</strong> {{ $programNames }}
                </div>

                <table class="chk-table">
                    @for($i = 0; $i < max(count($leftColItems), count($rightColItems)); $i++)
                    <tr>
                        <td>
                            @if(isset($leftColItems[$i]))
                            <span class="chk-box">{!! $leftColItems[$i]['checked'] ? '&#10004;' : '&nbsp;' !!}</span>{{ $leftColItems[$i]['label'] }}
                            @endif
                        </td>
                        <td>
                            @if(isset($rightColItems[$i]))
                            <span class="chk-box">{!! $rightColItems[$i]['checked'] ? '&#10004;' : '&nbsp;' !!}</span>{{ $rightColItems[$i]['label'] }}
                            @endif
                        </td>
                    </tr>
                    @endfor
                </table>

                @if(!$anyMatched)
                <div style="font-size: 10px; margin-bottom: 4px;">
                    <strong>Lainnya:</strong> {{ $programNames }}
                </div>
                @endif

                <div class="amount-row">
                    <span class="rp-label">Rp.</span>
                    <span class="amount-box">{{ number_format($transaction->gross_amount, 0, ',', '.') }}</span>
                </div>

                <div class="terbilang-title">Terbilang:</div>
                <div class="terbilang-val">{{ strtolower($terbilang) }}</div>

                <div class="doa-box">
                    <strong>Ajarakallahu fiima a'thoita wa baraka fiimaa abqoita wa ja'alahu laka thohuuran</strong><br>
                    Semoga Allah menerima harta yang diberikan, memberkahkan harta yang masih dalam genggaman, dan menjadikannya suci.
                </div>
            </td>

            <!-- Right Side -->
            <td class="col-right">
                <div class="quote-box">
                    <strong>Allah Ta'ala berfirman:</strong><br>
                    {{ $b['receipt_quote'] ?? '' }}
                </div>

                <div class="date-center">{{ $cityShort }}, {{ $paidDateStr }}</div>

                <table class="sign-table">
                    <tr>
                        <td>
                            <strong>Donatur</strong>
                            <div class="stamp-area"></div>
                            <div style="font-size: 10px; color: #334155;">{{ $transaction->donor->name }}</div>
                        </td>
                        <td>
                            <strong>Petugas</strong>
                            <div class="stamp-area">
                                @if(!empty($b['stamp_data_uri']))
                                <img src="{{ $b['stamp_data_uri'] }}" alt="Stempel" class="stamp-img">
                                @endif
                            </div>
                            <div style="font-size: 10px; font-weight: bold;">{{ $b['leader_name'] ?? 'Petugas Resmi' }}</div>
                        </td>
                    </tr>
                </table>

                <div class="recorder">Dicatat oleh: {{ $recorderName }}</div>

                @if(!empty($b['receipt_bank_info']))
                <div class="bank-box">
                    <div class="bank-label">Salurkan Zakat, Infaq, Sedekah &amp; Wakaf Anda melalui:</div>
                    <div class="bank-main">{{ $b['receipt_bank_info'] }}</div>
                </div>
                @endif
            </td>
        </tr>
    </table>

    <!-- Footer Note & QR Verification -->
    <table class="bottom-bar">
        <tr>
            <td style="width: 82%;">
                <strong>Catatan:</strong> {{ $prayers !== '' ? $prayers : $programNames }}
                • Metode: {{ strtoupper($transaction->payment_type) }} ({{ strtoupper($transaction->payment_channel) }}).
                @if(!empty($b['has_zakat']))
                    <br>Bukti Setor Zakat (BSZ) / ZISWAF resmi sesuai prinsip syariah PSAK 109 &amp; UU No. 23 Tahun 2011.
                @endif
                @if(!empty($b['legal_sk_baznas']) || !empty($b['legal_npwp']))
                    <br>{{ trim(($b['legal_sk_baznas'] ?? '') . ' • ' . ($b['legal_npwp'] ?? ''), ' •') }}
                @endif
            </td>
            <td style="width: 18%; text-align: right;">
                @if(!empty($b['qr_data_uri']))
                <img src="{{ $b['qr_data_uri'] }}" alt="QR Verifikasi" style="width: 44px; height: 44px; border: 1px solid #cbd5e1; padding: 2px; background: #fff;">
                <div style="font-size: 7.5px; color: #64748b;">Scan Verifikasi</div>
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>
