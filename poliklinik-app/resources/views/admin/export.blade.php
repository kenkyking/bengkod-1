<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data {{ ucfirst($data) }}</title>
    <style>
        body { font: 10pt "DejaVu Sans", sans-serif; color: #1e293b; }
        h1 { font-size: 17pt; margin-bottom: 4px; }
        p { color: #475569; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; word-wrap: break-word; }
        th { background: #334155; color: white; }
        tr:nth-child(even) { background: #f1f5f9; }
        .number { text-align: right; }
    </style>
</head>
<body>
    <h1>Data {{ ucfirst($data) }}</h1>
    <p>Poliklinik &middot; {{ now()->format('d/m/Y') }} &middot; {{ $rows->count() }} data</p>
    <table>
        <thead><tr>
            @foreach ($headings as $heading)
                <th>{{ $heading }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td class="{{ is_int($value) ? 'number' : '' }}">{{ is_int($value) ? number_format($value, 0, ',', '.') : ($value ?? '-') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
