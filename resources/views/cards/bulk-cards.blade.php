<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Emisión Masiva de Carnets Escolares</title>
    <style>
        @page {
            margin: 8mm 6mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #ffffff;
            color: #0f172a;
            font-size: 8pt;
        }
        .page-break {
            page-break-after: always;
        }
        .grid-page {
            width: 100%;
            height: 100%;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-cell {
            width: 50%;
            padding: 3mm 4mm;
            vertical-align: top;
            text-align: center;
        }
        .card-frame {
            width: 54mm;
            height: 85.6mm;
            margin: 0 auto;
            border: 1px dashed #94a3b8;
            border-radius: 2mm;
            background: #ffffff;
            overflow: hidden;
            text-align: left;
            position: relative;
        }
        .header {
            background: #1e3a8a;
            color: #ffffff;
            text-align: center;
            padding: 3mm 2mm 2mm 2mm;
            border-bottom: 2px solid #fbbf24;
        }
        .header .school-name {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            text-transform: uppercase;
            line-height: 1.1;
        }
        .header .badge-title {
            font-size: 5pt;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #fbbf24;
            font-weight: 700;
            margin-top: 0.8mm;
        }
        .header .year-tag {
            font-size: 4.5pt;
            color: #93c5fd;
            margin-top: 0.3mm;
        }
        .body {
            text-align: center;
            padding: 1.8mm 2.5mm 1mm 2.5mm;
        }
        .photo-wrapper {
            margin: 0 auto 1.2mm auto;
            width: 23mm;
            height: 28mm;
            border: 1.2px solid #1e3a8a;
            border-radius: 1.5mm;
            overflow: hidden;
            background: #f1f5f9;
        }
        .photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .photo-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 5pt;
            padding: 1.5mm;
            text-align: center;
        }
        .student-code {
            display: inline-block;
            background: #e0e7ff;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 6pt;
            padding: 0.4mm 2mm;
            border-radius: 1mm;
            letter-spacing: 0.5px;
            margin-bottom: 0.8mm;
        }
        .student-name {
            font-size: 7pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.15;
            text-transform: uppercase;
            margin-bottom: 0.8mm;
            height: 5.5mm;
            overflow: hidden;
        }
        .academic-info {
            font-size: 5.8pt;
            color: #334155;
            font-weight: 600;
            line-height: 1.15;
            text-transform: uppercase;
            margin-bottom: 1.2mm;
        }
        .qr-section {
            text-align: center;
            padding: 0.3mm 0 1.5mm 0;
        }
        .qr-wrapper {
            margin: 0 auto;
            width: 21mm;
            height: 21mm;
            padding: 0.6mm;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.2mm;
        }
        .qr-wrapper img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .footer {
            background: #0f172a;
            color: #cbd5e1;
            font-size: 4.2pt;
            text-align: center;
            padding: 1mm 1.5mm;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    @foreach ($chunks as $chunkIndex => $chunk)
        <div class="grid-page {{ !$loop->last ? 'page-break' : '' }}">
            <table class="grid-table">
                @for ($row = 0; $row < 4; $row++)
                    <tr>
                        @for ($col = 0; $col < 2; $col++)
                            @php
                                $index = ($row * 2) + $col;
                                $card = $chunk[$index] ?? null;
                            @endphp
                            <td class="grid-cell">
                                @if ($card)
                                    <div class="card-frame">
                                        <div class="header">
                                            <div class="school-name">{{ $card['institution_name'] }}</div>
                                            <div class="badge-title">IDENTIFICACIÓN ESCOLAR</div>
                                            <div class="year-tag">AÑO {{ $card['school_year'] ?? date('Y') }}</div>
                                        </div>

                                        <div class="body">
                                            <div class="photo-wrapper">
                                                @if (!empty($card['photo_base64']))
                                                    <img src="{{ $card['photo_base64'] }}" alt="Foto">
                                                @else
                                                    <div class="photo-placeholder">
                                                        <div style="font-size: 12pt; margin-bottom: 0.5mm;">👤</div>
                                                        <span>FOTO PENDIENTE</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="student-code">{{ $card['student']['code'] }}</div>
                                            <div class="student-name">{{ $card['student']['full_name'] }}</div>
                                            <div class="academic-info">
                                                {{ $card['academic_level'] ?? 'NIVEL PENDIENTE' }}<br>
                                                {{ $card['classroom_name'] ?? 'AULA PENDIENTE' }}@if(!empty($card['shift_name'])) · {{ $card['shift_name'] }}@endif
                                            </div>

                                            <div class="qr-section">
                                                <div class="qr-wrapper">
                                                    @if (!empty($card['qr_base64']))
                                                        <img src="{{ $card['qr_base64'] }}" alt="QR">
                                                    @else
                                                        <div style="font-size: 4.5pt; color: #dc2626; padding-top: 7mm;">QR PENDIENTE</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="footer">
                                            CONTROL DE ASISTENCIA Y ACCESO ESCOLAR
                                        </div>
                                    </div>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @endfor
            </table>
        </div>
    @endforeach
</body>
</html>
