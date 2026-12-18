<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>{{ $row->reference }}</title><style>body{font:15px Arial,sans-serif;max-width:760px;margin:40px auto;color:#172b23}h1,h2{text-align:center}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ddd;padding:12px;text-align:left}.notice{border:1px solid #999;padding:10px;margin:15px 0}@media print{button{display:none}}</style></head><body>
<h1>{{ $school->name ?? 'School' }}</h1>
<h2>{{ $row->reverses_id?'Reversal Voucher':($row->kind==='opening'?'Opening Balance Voucher':'Other Receipt') }}</h2>
<div class="notice">Status: {{ strtoupper($row->status) }} @if($row->status!=='posted') — NOT POSTED @endif</div>
<table>
<tr><th>Reference</th><td>{{ $row->reference }}</td></tr>
<tr><th>Date</th><td>{{ $row->entry_date }}</td></tr>
<tr><th>Account</th><td>{{ $row->account_name }}</td></tr>
<tr><th>Category</th><td>{{ $row->category_name }} / {{ $row->classification_name ?? (\App\Services\ReceiptClassification::TYPES[$row->classification] ?? ucfirst($row->classification)) }}</td></tr>
<tr><th>Received from</th><td>{{ $row->received_from??'—' }}</td></tr>
<tr><th>Mode / bank reference</th><td>{{ $row->mode??'—' }} / {{ $row->bank_reference??'—' }}</td></tr>
<tr><th>Amount</th><td>₹{{ number_format($row->amount,2) }} {{ $row->side==='debit'?'Dr':'Cr' }}</td></tr>
<tr><th>Remarks</th><td>{{ $row->remarks??'—' }}</td></tr>
@if($row->reverses_id)<tr><th>Original record</th><td>#{{ $row->reverses_id }}</td></tr>@endif
</table><p>ERP journal #{{ $row->journal_id }}</p><p>This document records ERP ledger status; it is not a bank confirmation.</p><button onclick="window.print()">Print</button>
</body></html>
