<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        {{ $proposal->letter->letter_type ?: 'Surat Dinas' }}
        - {{ $proposal->letter->number ?: $proposal->reference_number }}
    </title>

    <style>
        @page {
            size: A4;
            margin: 0;
        }

        :root {
            --ink: #111111;
            --muted: #444444;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #f1f3f5;
            color: var(--ink);
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.55;
        }

        .screen-toolbar {
            width: min(210mm, calc(100% - 32px));
            margin: 20px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .screen-toolbar button {
            border: 0;
            padding: 10px 16px;
            border-radius: 6px;
            background: #1f2937;
            color: #ffffff;
            font-family: Arial, sans-serif;
            font-size: 13px;
            cursor: pointer;
        }

        .screen-toolbar button:hover {
            opacity: .92;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 24px;
            padding: 20mm 20mm 20mm 25mm;
            background: #ffffff;
        }

        /* =========================
           KOP SURAT
           ========================= */

        .letterhead {
            width: 100%;
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 3px double var(--ink);
        }

        .letterhead .government {
            margin: 0;
            font-size: 13pt;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: .15px;
        }

        .letterhead .department {
            margin: 2px 0 0;
            font-size: 15pt;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: .15px;
        }

        .letterhead .city {
            margin: 2px 0 0;
            font-size: 12pt;
            font-weight: 700;
            line-height: 1.15;
        }

        .letterhead .address {
            margin: 5px auto 0;
            max-width: 170mm;
            font-size: 9.5pt;
            line-height: 1.3;
        }

        /* =========================
           JUDUL SURAT
           ========================= */

        .letter-title {
            text-align: center;
            margin: 28px 0 18px;
        }

        .letter-title h1 {
            margin: 0;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            line-height: 1.2;
        }

        .letter-title .number {
            margin-top: 5px;
            font-size: 11pt;
        }

        /* =========================
           META SURAT
           ========================= */

        .metadata {
            width: 100%;
            margin-top: 4px;
            border-collapse: collapse;
        }

        .metadata td {
            padding: 1px 0;
            vertical-align: top;
        }

        .metadata .label {
            width: 23mm;
            white-space: nowrap;
        }

        .metadata .colon {
            width: 7mm;
            text-align: center;
        }

        .metadata .value {
            width: auto;
        }

        /* =========================
           TUJUAN
           ========================= */

        .recipient {
            margin-top: 24px;
            margin-bottom: 22px;
        }

        .recipient .greeting {
            margin: 0 0 2px;
        }

        .recipient .destination {
            margin: 0;
            padding-left: 12mm;
        }

        /* =========================
           ISI SURAT
           ========================= */

        .letter-body {
            margin-top: 4px;
            text-align: justify;
            white-space: pre-wrap;
            word-break: normal;
            overflow-wrap: break-word;
        }

        /* =========================
           TANDA TANGAN
           ========================= */

        .signature {
            width: 72mm;
            margin: 45px 0 0 auto;
            page-break-inside: avoid;
        }

        .signature .place-date {
            margin-bottom: 2px;
        }

        .signature .capacity {
            font-weight: 700;
            margin-bottom: 0;
        }

        .signature .position {
            margin-top: 0;
        }

        .signature-space {
            height: 28mm;
        }

        .signature .name {
            font-weight: 700;
            text-decoration: underline;
        }

        .signature .legal-basis {
            margin-top: 5px;
            font-size: 9.5pt;
            line-height: 1.3;
        }

        /* =========================
           FOOTER
           ========================= */

        .document-footer {
            margin-top: 26px;
            padding-top: 6px;
            border-top: 1px solid #777;
            font-family: Arial, sans-serif;
            font-size: 8.5pt;
            color: var(--muted);
            text-align: center;
        }

        /* =========================
           PRINT
           ========================= */

        @media print {
            html,
            body {
                background: #ffffff;
            }

            .screen-toolbar {
                display: none !important;
            }

            .page {
                width: 210mm;
                min-height: 297mm;
                margin: 0;
                padding: 20mm 20mm 20mm 25mm;
                box-shadow: none;
            }

            .document-footer {
                color: #555555;
            }
        }

        @media screen {
            .page {
                box-shadow: 0 4px 18px rgba(0, 0, 0, .08);
            }
        }
    </style>
</head>

<body>

    {{-- Hanya tampil di layar, tidak ikut tercetak --}}
    <div class="screen-toolbar">
        <button type="button" onclick="window.print()">
            Cetak Surat
        </button>
    </div>

    <main class="page">

        {{-- =========================
             KOP INSTANSI
             ========================= --}}
        <header class="letterhead">
            <p class="government">
                PEMERINTAH KOTA PALEMBANG
            </p>

            <p class="department">
                DINAS PEKERJAAN UMUM DAN PENATAAN RUANG
            </p>

            <p class="city">
                KOTA PALEMBANG
            </p>

            <div class="address">
                {{ \App\Models\SystemSetting::valueOf('office_address', 'Kota Palembang') }}
            </div>
        </header>


        {{-- =========================
             JUDUL SURAT
             ========================= --}}
        <section class="letter-title">

            <h1>
                {{ strtoupper($proposal->letter->letter_type ?: 'SURAT DINAS') }}
            </h1>

            <div class="number">
                Nomor: {{ $proposal->letter->number ?: '-' }}
            </div>

        </section>


        {{-- =========================
             INFORMASI SURAT
             ========================= --}}
        <table class="metadata">

            <tr>
                <td class="label">Lampiran</td>
                <td class="colon">:</td>
                <td class="value">-</td>
            </tr>

            <tr>
                <td class="label">Perihal</td>
                <td class="colon">:</td>
                <td class="value">
                    <strong>{{ $proposal->letter->subject }}</strong>
                </td>
            </tr>

        </table>


        {{-- =========================
             TUJUAN
             =========================
             Tidak memaksakan nama/alamat
             penerima karena field tersebut
             belum tersedia pada schema letter.
             ========================= --}}
        <section class="recipient">

            <p class="greeting">
                Yth.
            </p>

            <p class="destination">
                ........................................................
                <br>
                di
                <br>
                <strong>Palembang</strong>
            </p>

        </section>


        {{-- =========================
             ISI SURAT
             ========================= --}}
        <section class="letter-body">
{{ $proposal->letter->body }}
        </section>


        {{-- =========================
             TANDA TANGAN
             ========================= --}}
        <section class="signature">

            <div class="place-date">
                Palembang,
                {{
                    optional($proposal->letter->finalized_at)->translatedFormat('d F Y')
                    ?? optional($proposal->letter->letter_date)->translatedFormat('d F Y')
                    ?? now()->translatedFormat('d F Y')
                }}
            </div>

            <div class="capacity">
                {{ $proposal->letter->signer_capacity ?: 'PEJABAT BERWENANG' }}
            </div>

            @if($proposal->letter->signer_position)
                <div class="position">
                    {{ $proposal->letter->signer_position }}
                </div>
            @endif

            <div class="signature-space"></div>

            <div class="name">
                {{ $proposal->letter->signer_name ?: '........................................................' }}
            </div>

            @if($proposal->letter->signer_legal_basis)
                <div class="legal-basis">
                    Dasar kewenangan:
                    {{ $proposal->letter->signer_legal_basis }}
                </div>
            @endif

        </section>


        {{-- =========================
             FOOTER
             ========================= --}}
        <footer class="document-footer">
            Dokumen final diterbitkan melalui Sistem Informasi
            Digitalisasi Administrasi Kepegawaian.
        </footer>

    </main>

</body>
</html>