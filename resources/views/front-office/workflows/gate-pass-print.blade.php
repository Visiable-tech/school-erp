<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ \App\Support\FrontOfficeWorkflows::reference($kind,$item->id) }}</title>
<style>
body{font-family:Arial,sans-serif;color:#172a20;margin:28px auto;max-width:680px;padding:12px}
h1,h2{text-align:center;margin:6px}h1{font-size:21px}h2{font-size:18px}
table{border-collapse:collapse;width:100%;margin:18px 0}th,td{border:1px solid #bbb;text-align:left;padding:9px;vertical-align:top}th{width:37%;background:#f3f5f4}button{padding:9px 16px}@media print{button{display:none}body{margin:0}}
</style>
</head>
<body>
<h1>{{ $schoolName??'School' }}</h1>
<h2>Gate Pass Record</h2>
<table>
<tr><th>Pass Reference</th><td>{{ \App\Support\FrontOfficeWorkflows::reference($kind,$item->id) }}</td></tr>
<tr><th>Current Status</th><td>{{ $def['statuses'][$item->status]??$item->status }}</td></tr>
<tr><th>Pass Date / Planned Exit</th><td>{{ $item->record_date }} {{ substr($item->record_time??'',0,5) }}</td></tr>
<tr><th>Person</th><td>{{ $item->contact_name }} ({{ ucfirst($item->person_type??'') }})</td></tr>
<tr><th>Student name</th><td>{{ $item->student_name??'—' }}</td></tr>
<tr><th>Accompanying Person</th><td>{{ $item->assigned_to??'—' }}</td></tr>
<tr><th>Purpose / Destination</th><td>{{ $item->subject }} / {{ $item->destination??'—' }}</td></tr>
<tr><th>Authorization Recorded By Name</th><td>{{ $item->authorized_by??'Not recorded' }}</td></tr>
<tr><th>Expected Return</th><td>{{ $item->expected_return_at??'—' }}</td></tr>
<tr><th>Actual Exit / Return</th><td>{{ $item->exit_at??'—' }} / {{ $item->return_at??'—' }}</td></tr>
</table>
<p>School authorization and identity must be independently verified before allowing exit. This printed record alone is not release permission.</p>
<div style="display:flex;justify-content:space-between;margin-top:40px"><span>Authorized signature: __________________</span><span>Gate staff: ______________</span></div>
<button onclick="window.print()" style="margin-top:25px">Print</button>
</body>
</html>
