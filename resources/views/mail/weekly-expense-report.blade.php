<x-mail::message>
# Weekly Expense Report

{{ $company->name }} expense activity from {{ $start->toFormattedDateString() }} to {{ $end->toFormattedDateString() }}.

<x-mail::table>
| Category | Count | Total |
| :--- | ---: | ---: |
@forelse ($summary as $row)
| {{ $row->category }} | {{ $row->expense_count }} | {{ number_format((float) $row->total_amount, 2) }} |
@empty
| No expenses | 0 | 0.00 |
@endforelse
| **Total** |  | **{{ number_format($total, 2) }}** |
</x-mail::table>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
