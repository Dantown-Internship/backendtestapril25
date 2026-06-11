<x-mail::message>
# Weekly Expense Report — {{ $company->name }}

**Period:** {{ $since->toFormattedDateString() }} – {{ now()->toFormattedDateString() }}
**Total expenses:** {{ $expenseCount }}
**Total amount:** {{ number_format($totalAmount / 100, 2) }}

@if ($expenseCount > 0)
The full report is attached as a spreadsheet.
@else
No expenses were recorded this week.
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
