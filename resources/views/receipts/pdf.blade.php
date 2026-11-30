<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $bill->receipt_no }}</title>
    <style>
        body { font-family: 'DejaVu Sans', Arial, sans-serif; margin: 28px; }
    </style>
</head>
<body>
    @include('receipts._body', ['bill' => $bill])
</body>
</html>