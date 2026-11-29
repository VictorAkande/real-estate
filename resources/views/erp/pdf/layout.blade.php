<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 34px 44px 70px 44px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #111; line-height: 1.5; }
        .header { border-bottom: 3px solid #c3002f; padding-bottom: 10px; margin-bottom: 18px; }
        .company { font-size: 18px; font-weight: bold; color: #0b0b0b; }
        .company-meta { color: #555; font-size: 10px; }
        .doc-title { font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin: 6px 0 2px; }
        .muted { color: #666; }
        table.grid { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table.grid th, table.grid td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; vertical-align: top; }
        table.grid th { background: #f5f5f5; width: 38%; font-weight: normal; color: #444; }
        .right { text-align: right; }
        .amount { font-size: 15px; font-weight: bold; }
        .stamp { position: absolute; top: 62px; right: 10px; padding: 8px 14px; border: 3px solid; border-radius: 8px; font-weight: bold; text-align: center; transform: rotate(-12deg); font-size: 12px; text-transform: uppercase; }
        .stamp.ok { color: #15803d; border-color: #15803d; }
        .stamp.pending { color: #b45309; border-color: #b45309; }
        .verify { margin-top: 24px; border-top: 1px dashed #bbb; padding-top: 10px; }
        .verify td { vertical-align: middle; }
        .sign { margin-top: 46px; }
        table.sign td { vertical-align: top; width: 50%; }
        .sign-line { border-top: 1px solid #333; width: 220px; padding-top: 4px; }
        h3 { font-size: 12px; margin: 16px 0 4px; text-transform: uppercase; }
        p { margin: 0 0 8px; }
        ol li { margin-bottom: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $company['name'] }}</div>
        <div class="company-meta">
            {{ collect([$company['address'], $company['phone'], $company['email']])->filter()->implode(' · ') }}
        </div>
    </div>

    @yield('body')

    <table class="verify" width="100%">
        <tr>
            <td width="130"><img src="{{ $qr }}" width="110" height="110" alt="QR code"></td>
            <td class="muted">
                Scan this code to confirm this @yield('kind') is genuine and see its current status in {{ $company['name'] }}'s records.
                <br>@yield('reference')
            </td>
        </tr>
    </table>
</body>
</html>
