<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Weekly expense report</title>
</head>
<body>
    <h1>{{ $companyName }} weekly expense report</h1>
    <p>
        Reporting period:
        {{ $startsAt->setTimezone($timezone)->format('M j, Y H:i T') }}
        to
        {{ $endsAt->setTimezone($timezone)->format('M j, Y H:i T') }}
        (end exclusive)
    </p>
    <p>Total expenses: {{ $expenseCount }}</p>
    <p>Total amount: {{ $totalAmount }}</p>

    <h2>By category</h2>
    @if ($categories === [])
        <p>No expenses were recorded during this period.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th align="left">Category</th>
                    <th align="right">Count</th>
                    <th align="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category['category'] }}</td>
                        <td align="right">{{ $category['expense_count'] }}</td>
                        <td align="right">{{ $category['total_amount'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
