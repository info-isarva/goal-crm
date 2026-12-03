<x-mail::message>
# Mail to Bank — {{ $case->case_no ?: 'Case' }}

{{ $bodyText }}

## Customer details
- **Customer name:** {{ $snapshot['customer_name'] ?? ($case->customer_name ?: '—') }}
- **Bank Login ID:** {{ $snapshot['bank_login_id'] ?? '—' }}
- **Loan account number:** {{ $snapshot['loan_account_number'] ?? '—' }}
- **Loan disbursement amount:** {{ $snapshot['disbursement_amount'] ?? '—' }}
- **Disbursement date:** {{ $snapshot['disbursement_date'] ?? '—' }}
- **Case reference:** {{ $snapshot['case_no'] ?? ($case->case_no ?: '—') }}
- **Product:** {{ $snapshot['product'] ?? ($case->product ?: '—') }}
- **Lender:** {{ $snapshot['lender'] ?? ($case->lender_name ?: '—') }}
- **Branch:** {{ $case->orgUnit?->name ?: '—' }}

An empty Mail-to-Bank Excel template is attached (field labels only). Please fill the sheet and reply with the completed file.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
