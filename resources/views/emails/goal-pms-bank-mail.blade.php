<x-mail::message>
# Mail to Bank — {{ $case->case_no ?: 'Case' }}

{{ $bodyText }}

**Customer:** {{ $case->customer_name ?: '—' }}  
**Product:** {{ $case->product ?: '—' }}  
**Branch:** {{ $case->orgUnit?->name ?: '—' }}

Please find the Mail-to-Bank Excel pack attached. Reply to your CRM contact with confirmation or rejection notes.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
