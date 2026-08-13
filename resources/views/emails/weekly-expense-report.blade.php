<!DOCTYPE html>
<html>
<body style="font-family: sans-serif; color: #1f2933;">
    <p>Hi {{ $admin->name }},</p>

    <p>Here's what {{ $admin->company->name }} spent this week:</p>

    <table cellpadding="6" style="border-collapse: collapse; width: 100%;">
        <thead>
            <tr style="text-align: left; border-bottom: 1px solid #ccc;">
                <th>Title</th>
                <th>Category</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($expenses as $expense)
                <tr style="border-bottom: 1px solid #eee;">
                    <td>{{ $expense->title }}</td>
                    <td>{{ $expense->category }}</td>
                    <td>{{ number_format($expense->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p><strong>Total: {{ number_format($total, 2) }}</strong></p>
</body>
</html>
