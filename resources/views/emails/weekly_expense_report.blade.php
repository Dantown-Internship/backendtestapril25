<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Weekly Expense Report</title>
</head>
<body>
    <h1>Weekly Expense Report — {{ $company->name }}</h1>

    <p>Hello,</p>

    <p>This is the weekly expense report for <strong>{{ $company->name }}</strong>.</p>

    <p>Users in company: {{ $company->users->count() }}</p>

    <p>Regards,<br/>The Team</p>
</body>
</html>
