<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carnet Escolar - {{ $card['student']['code'] }}</title>
    <style>
        @page {
            margin: 0;
            padding: 0;
            size: 54mm 85.6mm portrait;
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
            width: 54mm;
            height: 85.6mm;
            overflow: hidden;
            font-size: 8pt;
            position: relative;
        }
        .card-container {
            width: 54mm;
            height: 85.6mm;
            position: relative;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .header {
            background: #1e3a8a;
            color: #ffffff;
            text-align: center;
            padding: 3.5mm 2mm 2.5mm 2mm;
            border-bottom: 2.5px solid #fbbf24;
        }
        .header .school-name {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            line-height: 1.1;
        }
        .header .badge-title {
            font-size: 5.5pt;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #fbbf24;
            font-weight: 700;
            margin-top: 1mm;
        }
        .header .year-tag {
            font-size: 5pt;
            color: #93c5fd;
            margin-top: 0.5mm;
        }
        .body {
            text-align: center;
            padding: 2mm 3mm 1mm 3mm;
        }
        .photo-wrapper {
            margin: 0 auto 1.5mm auto;
            width: 25mm;
            height: 30mm;
            border: 1.5px solid #1e3a8a;
            border-radius: 2mm;
            overflow: hidden;
            background: #f1f5f9;
            position: relative;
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
            font-size: 5.5pt;
            padding: 2mm;
            text-align: center;
        }
        .student-code {
            display: inline-block;
            background: #e0e7ff;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 6.5pt;
            padding: 0.5mm 2.5mm;
            border-radius: 1mm;
            letter-spacing: 0.5px;
            margin-bottom: 1mm;
        }
        .student-name {
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.15;
            text-transform: uppercase;
            margin-bottom: 1mm;
            height: 6mm;
            overflow: hidden;
        }
        .academic-info {
            font-size: 6.5pt;
            color: #334155;
            font-weight: 600;
            line-height: 1.2;
            text-transform: uppercase;
            margin-bottom: 1.5mm;
        }
        .qr-section {
            text-align: center;
            padding: 0.5mm 0 2mm 0;
        }
        .qr-wrapper {
            margin: 0 auto;
            width: 23mm;
            height: 23mm;
            padding: 0.8mm;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.5mm;
        }
        .qr-wrapper img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .footer {
            background: #0f172a;
            color: #cbd5e1;
            font-size: 4.5pt;
            text-align: center;
            padding: 1.2mm 2mm;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="card-container">
        <div class="header">
            <div class="school-name">{{ $card['institution_name'] }}</div>
            <div class="badge-title">IDENTIFICACIÓN ESCOLAR</div>
            <div class="year-tag">AÑO ACADÉMICO {{ $card['school_year'] ?? date('Y') }}</div>
        </div>

        <div class="body">
            <div class="photo-wrapper">
                @if (!empty($card['photo_base64']))
                    <img src="{{ $card['photo_base64'] }}" alt="Foto Alumno">
                @else
                    <div class="photo-placeholder">
                        <div style="font-size: 14pt; margin-bottom: 1mm;">👤</div>
                        <span>FOTO PENDIENTE</span>
                    </div>
                @endif
            </div>

            <div class="student-code">{{ $card['student']['code'] }}</div>
            <div class="student-name">{{ $card['student']['full_name'] }}</div>
            <div class="academic-info">
                {{ $card['academic_level'] ?? 'NIVEL NO ASIGNADO' }}<br>
                {{ $card['classroom_name'] ?? 'AULA NO ASIGNADA' }}@if(!empty($card['shift_name'])) · {{ $card['shift_name'] }}@endif
            </div>

            <div class="qr-section">
                <div class="qr-wrapper">
                    @if (!empty($card['qr_base64']))
                        <img src="{{ $card['qr_base64'] }}" alt="QR">
                    @else
                        <div style="font-size: 5pt; color: #dc2626; padding-top: 8mm;">QR PENDIENTE</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="footer">
            CONTROL DE ASISTENCIA Y ACCESO ESCOLAR
        </div>
    </div>
</body>
</html>
