<x-mail::message>
# Company Invoice

@if($case)
**Case:** {{ $case->case_no }} · **Customer:** {{ $case->customer_name }}
@endif

@if($item->company_invoice_number)
**Invoice:** {{ $item->company_invoice_number }}
@endif

{!! nl2br(e($bodyText)) !!}

Thanks,<br>
{{ config('app.name') }} Accounts
</x-mail::message>
