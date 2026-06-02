@component('mail::message')
# Weekly Expense Report

Dear {{ $admin->name }},

Here's the weekly expense report for **{{ $company->name }}**.

## Summary
- **Total Expenses This Week:** ${{ number_format($totalAmount, 2) }}
- **Number of Expenses:** {{ count($expenses) }}
- **Period:** {{ now()->startOfWeek()->format('M d, Y') }} - {{ now()->endOfWeek()->format('M d, Y') }}

## Expense Details

@if(count($expenses) > 0)
| User | Title | Category | Amount | Date |
|------|-------|----------|--------|------|
@foreach($expenses as $expense)
| {{ $expense->user->name }} | {{ $expense->title }} | {{ $expense->category }} | ${{ number_format($expense->amount, 2) }} | {{ $expense->created_at->format('M d, Y') }} |
@endforeach
@else
No expenses were recorded this week.
@endif

---

Best regards,  
**Expense Management System**
@endcomponent
