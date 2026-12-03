<x-mail::message>
# Mail to Bank — {{ $case->case_no ?: 'Case' }}

{{ $bodyText }}

## Customer details
- **Case:** {{ $case->case_no ?: '—' }}
- **Customer:** {{ $case->customer_name ?: '—' }}
- **Product:** {{ $case->product ?: '—' }}
- **Branch:** {{ $case->orgUnit?->name ?: '—' }}
- **Loan amount:** {{ $case->loan_amount !== null ? number_format((float) $case->loan_amount, 2) : '—' }}

An empty Mail-to-Bank Excel template is attached (field labels only). Please fill the sheet and reply with the completed file.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
