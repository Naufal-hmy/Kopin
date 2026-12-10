<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1A2433; }
        h1 { font-size: 18px; color: #142B4A; margin-bottom: 4px; }
        .meta { font-size: 11px; color: #5F6B7A; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #DDE3EC; padding: 8px; text-align: left; }
        th { background-color: #142B4A; color: #FFFFFF; }
    </style>
</head>
<body>
    <h1>KOPIN — {{ $judul }}</h1>
    <div class="meta">Dicetak pada: {{ $dicetakPada }} WIB (Data simulasi fiktif)</div>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $h)
                    <th>{{ $h }}</th>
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
                    <td colspan="{{ count($headers) }}">Belum ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
