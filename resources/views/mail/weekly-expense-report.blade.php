<x-mail::message>

Hello {{ $admin->name }},

Here is the expense summary for **{{ $company->name }}** ({{ $report['period_start'] }} — {{ $report['period_end'] }}).

<x-mail::panel>
- **Total expenses:** {{ $report['expense_count'] }}
- **Total amount:** {{ $report['total_amount'] }}
</x-mail::panel>

@if (count($report['by_category']) > 0)
## By category

<x-mail::table>
| Category | Count | Total |
|:---------|------:|------:|
@foreach ($report['by_category'] as $category => $row)
| {{ $category }} | {{ $row['count'] }} | {{ $row['total'] }} |
@endforeach
</x-mail::table>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
