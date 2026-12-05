<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks Ledger Statement - {{ $my_class->name.' '.$section->name.' - '.$ex->name.' ('.$year.')' }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/print_tabulation.css') }}" />
    <style>
        body {
            background: #ffffff;
            margin: 0;
            padding: 16px;
            font-family: "Inter", "Segoe UI", Arial, sans-serif;
        }
        .print-ledger-shell {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
        }
    </style>
</head>
<body>
<div class="print-ledger-shell" id="print">
    @include('pages.support_team.marks.tabulation.partials._ledger_sheet', ['printMode' => true])
</div>
<script>
    window.addEventListener('load', function() {
        if (!window.location.search.includes('noprt=1')) {
            window.print();
        }
    });
</script>
</body>
</html>
