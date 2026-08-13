@component('mail::message')
# Weekly Expense Report

Hello {{ $company->name }},

Here is your company's expense summary for the week **{{ $from }}** to **{{ $to }}**.

@if ($summary->isEmpty())
No expenses were recorded for this period.
@else
@component('mail::table')
| Category | Expenses | Total Amount |
| :------- | -------: | -----------: |
@foreach ($summary as $row)
| {{ $row->category }} | {{ $row->total_count }} | {{ number_format((float) $row->total_amount, 2) }} |
@endforeach
| **Grand total** | **{{ (int) $summary->sum('total_count') }}** | **{{ number_format((float) $summary->sum('total_amount'), 2) }}** |
@endcomponent
@endif

Thanks,<br>
{{ config('app.name') }}

@component('mail::subcopy')
This report is generated automatically and sent weekly by the scheduler.
@endcomponent
@endcomponent
