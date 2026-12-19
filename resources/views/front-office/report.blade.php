@extends('layouts.admin')
@section('content')
<div class="container-fluid py-3"><h3>Front Office Reports &amp; Analytics</h3>@include('front-office.messages')
<form class="card card-body mb-3" method="GET"><div class="row g-2 align-items-end"><div class="col-md-4"><label for="from">From</label><input id="from" class="form-control" type="date" name="from" value="{{ $from }}"></div><div class="col-md-4"><label for="to">To</label><input id="to" class="form-control" type="date" name="to" value="{{ $to }}"></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></div></form>
<div class="card card-body mb-3"><h5>Daily Visitor Report</h5><div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Date</th><th>Visit Entries</th><th>Total People</th><th>Parent Visits</th><th>Other Visits</th><th>Details</th></tr></thead><tbody>@forelse($rows as $r)<tr><td>{{ $r->visit_date }}</td><td>{{ $r->entries }}</td><td>{{ $r->people }}</td><td>{{ $r->parents }}</td><td>{{ $r->entries-$r->parents }}</td><td><a href="{{ route('front-office.visitors',['date'=>$r->visit_date]) }}">View</a></td></tr>@empty<tr><td colspan="6">No visits recorded.</td></tr>@endforelse</tbody><tfoot><tr><th>Total</th><th>{{ $rows->sum('entries') }}</th><th>{{ $rows->sum('people') }}</th><th>{{ $rows->sum('parents') }}</th><th>{{ $rows->sum('entries')-$rows->sum('parents') }}</th><th></th></tr></tfoot></table></div></div>
<div class="card card-body">
    <h5>Workflow Summary</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead><tr><th>Register</th><th>Total records</th><th>Currently open</th><th>Action</th></tr></thead>
            <tbody>
                @foreach($workflowSummary as $kind=>$summary)
                    <tr>
                        <td>{{ $summary['definition']['title'] }}</td>
                        <td>{{ $summary['total'] }}</td>
                        <td>{{ $summary['open'] }}</td>
                        <td><a href="{{ route('front-office.workflows.index',['kind'=>$kind,'from'=>$from,'to'=>$to]) }}">View register</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <small class="text-muted">Records are selected by their register date; open counts use their latest status.</small>
</div>
</div>
@endsection
