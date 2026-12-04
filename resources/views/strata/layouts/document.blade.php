@php $money = fn ($c) => number_format($c / 100, 2); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        :root { --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; --accent: #4f46e5; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: var(--ink); font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .page { max-width: 820px; margin: 24px auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .toolbar { max-width: 820px; margin: 16px auto 0; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .btn { border: 1px solid var(--line); background: #fff; color: var(--ink); padding: 8px 14px; border-radius: 6px; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-danger { background: #dc2626; border-color: #dc2626; color: #fff; }
        .head { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid var(--ink); padding-bottom: 16px; }
        .head h1 { margin: 0; font-size: 20px; }
        .doc-title { text-align: right; } .doc-title h2 { margin: 0; font-size: 22px; letter-spacing: .04em; }
        .muted { color: var(--muted); } .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; color: var(--muted); }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .total td { font-weight: 700; border-top: 2px solid var(--ink); }
        .stamp { display: inline-block; border: 2px solid; padding: 2px 10px; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; }
        .stamp.void, .stamp.cancelled { color: #dc2626; } .stamp.paid, .stamp.posted { color: #15803d; } .stamp.issued, .stamp.partial { color: #b45309; }
        .foot { margin-top: 28px; font-size: 12px; color: var(--muted); }
        details { max-width: 820px; margin: 0 auto 24px; padding: 0 16px; }
        details form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        details input[type=text] { flex: 1; min-width: 240px; padding: 8px; border: 1px solid var(--line); border-radius: 6px; }
        .alert { max-width: 820px; margin: 12px auto 0; padding: 10px 14px; border-radius: 6px; }
        .alert-ok { background: #f0fdf4; color: #166534; } .alert-err { background: #fef2f2; color: #991b1b; }
        @media (max-width: 640px) { .page { padding: 20px; margin: 12px; } .head, .meta { display: block; } .doc-title { text-align: left; margin-top: 12px; } }
        @media print { body { background: #fff; } .page { box-shadow: none; margin: 0; max-width: none; padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="no-print">
        @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-err">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="alert alert-err">{{ $errors->first() }}</div>@endif
        <div class="toolbar">@yield('toolbar')<button type="button" class="btn btn-primary" onclick="window.print()">Print / Save PDF</button></div>
    </div>
    <main class="page">
        <div class="head">
            <div>
                <h1>{{ $scheme->name }}</h1>
                @if ($scheme->registration_no)<div class="muted">{{ $scheme->registration_no }}</div>@endif
                <div class="muted">{{ $scheme->property?->name }}@if($scheme->property?->address), {{ $scheme->property->address }}@endif @if($scheme->property?->postcode) {{ $scheme->property->postcode }}@endif @if($scheme->property?->city) {{ $scheme->property->city }}@endif</div>
            </div>
            <div class="doc-title">@yield('doc-title')</div>
        </div>
        @yield('content')
        <p class="foot">This is a computer-generated document. No signature is required.</p>
    </main>
    @yield('after')
</body>
</html>
