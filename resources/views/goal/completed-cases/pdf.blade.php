<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Completed Case {{ $case->case_no }}</title>
    <style>
        body{font-family: DejaVu Sans, sans-serif; font-size:11px; color:#0f172a}
        h1{font-size:18px; margin:0 0 4px}
        h2{font-size:13px; margin:16px 0 6px; color:#0f172a}
        .sub{color:#64748b; margin-bottom:12px}
        table{width:100%; border-collapse:collapse; margin-bottom:10px}
        th,td{border:1px solid #e2e8f0; padding:5px 7px; text-align:left; vertical-align:top}
        th{background:#f8fafc; font-size:10px}
        .muted{color:#64748b}
        .stage{margin-top:12px; page-break-inside:avoid}
    </style>
</head>
<body>
    <h1>Completed Case – Full Journey</h1>
    <div class="sub">{{ $case->case_no }} · {{ $case->customer_name }} · {{ $case->product }} · {{ $case->orgUnit?->name }} · {{ $case->payoutIsPaid() ? 'Completed' : 'Payout Released' }}</div>

    <table>
        <tr><th>Lead Ref</th><td>{{ $snapshot['lead_ref'] }}</td><th>BM Reco</th><td>{{ $snapshot['bm_reco'] }}</td></tr>
        <tr><th>Sanction</th><td>{{ $snapshot['sanction'] }}</td><th>Disbursed</th><td>{{ $snapshot['disbursed'] }}</td></tr>
        <tr><th>Pay-in</th><td>{{ $snapshot['payin'] }}</td><th>Payout</th><td>{{ $snapshot['payout'] }}</td></tr>
        <tr><th>Payout Paid</th><td>{{ $snapshot['payout_paid'] }}</td><th>Completed On</th><td>{{ $snapshot['completed_on'] }}</td></tr>
    </table>

    <h2>Journey</h2>
    <table>
        <thead>
            <tr><th>Stage</th><th>Detail</th><th>Completed</th><th>By</th><th>Status</th></tr>
        </thead>
        <tbody>
        @foreach($journeyRows as $row)
            <tr>
                <td>{{ $row['title'] }}</td>
                <td>{{ $row['desc'] }}</td>
                <td>{{ $row['at'] ? \Illuminate\Support\Carbon::parse($row['at'])->format('d M Y, h:i A') : '—' }}</td>
                <td>{{ $row['by'] }}@if(!empty($row['role'])) ({{ $row['role'] }})@endif</td>
                <td>{{ $row['status'] === 'na' ? 'Not Applicable' : 'Completed' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @foreach($journeyRows as $row)
        @php $drawer = $row['drawer'] ?? []; @endphp
        <div class="stage">
            <h2>{{ $row['title'] }}</h2>
            <div class="muted" style="margin-bottom:6px">
                {{ ($row['status'] ?? '') === 'na' ? 'Not Applicable' : 'Completed' }}
                · {{ $drawer['completed_at'] ?? '—' }}
                · {{ $drawer['completed_by'] ?? ($row['by'] ?? '—') }}
                @if(!empty($drawer['completed_role'])) ({{ $drawer['completed_role'] }}) @endif
                · Turnaround {{ $drawer['turnaround'] ?? '—' }}
            </div>

            <table>
                <thead><tr><th colspan="2">{{ $drawer['related_title'] ?? 'Related Information' }}</th></tr></thead>
                <tbody>
                @forelse(($drawer['related'] ?? []) as $item)
                    <tr><th style="width:32%">{{ $item['label'] }}</th><td>{{ $item['value'] }}</td></tr>
                @empty
                    <tr><td colspan="2" class="muted">No related details recorded.</td></tr>
                @endforelse
                </tbody>
            </table>

            @if(!empty($drawer['followups']))
                <table>
                    <thead>
                        <tr><th>Follow-up</th><th>Status</th><th>Scheduled</th><th>Assigned</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                    @foreach($drawer['followups'] as $followup)
                        <tr>
                            <td>{{ $followup['title'] }}</td>
                            <td>{{ $followup['status'] }}</td>
                            <td>{{ $followup['scheduled'] }}</td>
                            <td>{{ $followup['assigned'] }}@if(!empty($followup['role'])) ({{ $followup['role'] }})@endif</td>
                            <td>{{ $followup['notes'] ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif

            <table>
                <thead><tr><th>Document</th><th>Uploaded</th><th>Size</th></tr></thead>
                <tbody>
                @forelse(($drawer['documents'] ?? []) as $doc)
                    <tr>
                        <td>{{ $doc['name'] }}</td>
                        <td>{{ $doc['uploaded_on'] }}</td>
                        <td>{{ $doc['size'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No documents recorded for this stage.</td></tr>
                @endforelse
                </tbody>
            </table>

            <table>
                <tr><th style="width:18%">Remarks</th><td>{{ !empty($drawer['remarks']) ? $drawer['remarks'] : 'No remarks recorded for this stage.' }}</td></tr>
            </table>
        </div>
    @endforeach
</body>
</html>
