<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 0; padding: 14px; }
        .head { border-bottom: 2px solid #0284c7; padding-bottom: 6px; margin-bottom: 10px; }
        .title { font-size: 15px; font-weight: bold; color: #0284c7; margin: 0; }
        .sub { font-size: 10px; color: #6b7280; margin-top: 2px; }
        .summary { margin: 10px 0 12px; display: table; width: 100%; border-collapse: separate; border-spacing: 6px 0; }
        .sum-card { display: table-cell; background: #f0f9ff; border: 1px solid #bae6fd; padding: 6px 10px; border-radius: 4px; }
        .sum-label { font-size: 9px; color: #0369a1; }
        .sum-val { font-size: 12px; font-weight: bold; color: #0c4a6e; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; font-size: 9px; }
        table.data td { border: 1px solid #e5e7eb; padding: 4px 6px; font-size: 9px; }
        .empty { text-align: center; color: #6b7280; padding: 14px; }
        .foot { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="head">
        <p class="title">{{ $title }} — {{ config('app.name', 'TantriCell') }}</p>
        <div class="sub">{{ $subtitle }}</div>
    </div>

    @if (!empty($summary))
        <div class="summary">
            @foreach ($summary as $label => $value)
                <div class="sum-card">
                    <div class="sum-label">{{ $label }}</div>
                    <div class="sum-val">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="empty">Tidak ada data pada periode yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="foot">Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB</div>
</body>
</html>
