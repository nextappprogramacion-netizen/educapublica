<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #212529;
            margin: 16px;
        }
        .header {
            border-bottom: 2px solid #00A09D;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .title {
            font-size: 14px;
            font-weight: bold;
            color: #212529;
            margin: 0;
        }
        .meta {
            font-size: 9px;
            color: #6c757d;
            margin-top: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 5px 6px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            color: #4c4c4c;
        }
        td {
            border: 1px solid #eceef0;
            padding: 4px 6px;
            font-size: 9px;
        }
        tr:nth-child(even) td {
            background: #fcfcfc;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $report['title'] }}</p>
        <p class="meta">
            {{ $institutionName }} · Año Escolar: {{ $report['school_year'] ?? 'Actual' }} · Generado: {{ $generatedAt }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($report['headings'] as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach (array_values($row) as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['headings']) }}" style="text-align: center; padding: 14px;">
                        No se encontraron registros con los filtros aplicados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
