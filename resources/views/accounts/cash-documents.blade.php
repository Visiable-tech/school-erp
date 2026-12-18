@extends('accounts.shell')
@section('title',$kind==='opening'?'Opening Balances':'Other Receipts')
@section('accounts_content')
@php
    $baseTypes = \App\Services\ReceiptClassification::TYPES;
    $isOpening = $kind === 'opening';
    $routeName = 'accounts.cash-documents.'.($isOpening?'opening':'receipts');
    $money = fn($v) => '₹'.number_format((float)$v,2);
    $today = now()->toDateString();
    $currentYear = $years->first(fn($y)=>$y->start_date <= $today && $y->end_date >= $today);
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">{{ $isOpening?'Opening Balances':'Other Income & Funding Receipts' }}</h3>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('accounts.cash-documents.opening') }}">Opening Balances</a>
        <a class="btn btn-outline-secondary" href="{{ route('accounts.cash-documents.receipts') }}">Other Receipts</a>
        @unless($isOpening)
            <a class="btn btn-outline-primary" href="{{ route('accounts.cash-documents.classifications') }}">Manage Classifications</a>
        @endunless
    </div>
</div>
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if($isOpening)
    <div class="alert alert-info">Enter the verified cash or bank balance once, at the start of ledger accounting. Existing balances carry forward automatically. Do not enter opening balance again each year. For accounts with earlier history, reconcile rather than duplicate the balance.</div>
@else
    <div class="alert alert-info">Bank interest and other earned income are income. Investor contributions must be classified as capital or loan according to the actual arrangement. All entries require independent approval.</div>
@endif
<form method="GET" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="{{ $from }}"></div>
        <div class="col-md-3"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="{{ $to }}"></div>
        <div class="col"><button class="btn btn-primary">Filter</button> <button class="btn btn-outline-success" name="format" value="csv">Export CSV</button></div>
    </div>
</form>
@if($isOpening)
    <div class="card mb-3">
        <div class="card-header fw-bold">Cash &amp; Bank Balances — Posted Ledger</div>
        <div class="table-responsive"><table class="table table-bordered mb-0">
            <thead><tr><th>Account</th><th class="text-end">Opening {{ $from }}</th><th class="text-end">Closing {{ $to }}</th><th>Ledger</th></tr></thead>
            <tbody>@forelse($balances as $b)<tr><td>{{ $b->code }} — {{ $b->name }}</td><td class="text-end">{{ $money($b->opening) }}</td><td class="text-end">{{ $money($b->closing) }}</td><td><a href="{{ route('accounts.ledger.book',['id'=>$b->id,'from'=>$from,'to'=>$to]) }}">View ledger</a></td></tr>@empty<tr><td colspan="4">No accounts.</td></tr>@endforelse</tbody>
        </table></div>
        <div class="card-footer small text-muted">Opening includes initial opening entries on the first date. Balances are ledger balances, not verified bank statements. Fee and other operational records may not all be posted to the ledger.</div>
    </div>
@endif
@can('accounts.ledger.create')
    @unless($isOpening)
        <div class="card mb-3">
            <div class="card-header"><strong>Receipt Categories</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('accounts.cash-documents.category') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-5"><label class="form-label">Category name</label><input class="form-control" name="name" required maxlength="150" placeholder="Bank Interest / Investor Contribution"></div>
                    <div class="col-md-4"><label class="form-label">Classification</label><select class="form-select" name="classification_id" required><option value="">Select classification</option>
                    @foreach($classifications as $classification)
                        <option value="{{ $classification->id }}" @selected(old('classification_id')==$classification->id)>{{ $classification->name }}@if($classification->name!==$baseTypes[$classification->base_type]) — {{ $baseTypes[$classification->base_type] }}@endif</option>
                    @endforeach
                    </select></div>
                    <div class="col"><button class="btn btn-outline-primary">Add Category</button></div>
                </form>
                @if($categories->isNotEmpty())
                    <div class="table-responsive mt-3"><table class="table table-sm mb-0"><thead><tr><th>Category</th><th>Classification</th><th>Status</th><th>Action</th></tr></thead><tbody>
                    @foreach($categories as $c)
                        <tr><td>{{ $c->name }}</td><td>{{ $classificationNames->get($c->classification_id) ?? ($baseTypes[$c->classification] ?? $c->classification) }}</td><td>{{ $c->active?'Active':'Inactive' }}</td><td><form method="POST" action="{{ route('accounts.cash-documents.category.toggle',$c->id) }}">@csrf<input type="hidden" name="active" value="{{ $c->active?0:1 }}"><button class="btn btn-sm btn-outline-secondary">{{ $c->active?'Deactivate':'Activate' }}</button></form></td></tr>
                    @endforeach
                    </tbody></table></div>
                @endif
            </div>
        </div>
    @endunless
    <div class="card mb-3">
        <div class="card-header fw-bold">{{ $isOpening?'Set Initial Opening Balance':'Record Other Receipt' }}</div>
        <form class="card-body" action="{{ route('accounts.cash-documents.store',$kind) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">{{ $isOpening?'Opening date':'Receipt date' }} *</label><input class="form-control" type="date" name="entry_date" value="{{ old('entry_date',$today) }}" max="{{ $today }}" required></div>
                @unless($isOpening)
                    <div class="col-md-3"><label class="form-label">Academic year *</label><select class="form-select" name="academic_year_id" required><option value="">Select year</option>@foreach($years as $y)<option value="{{ $y->id }}" @selected(old('academic_year_id',$currentYear?->id)==$y->id)>{{ $y->name }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Category *</label><select class="form-select" name="category_id" required><option value="">Select category</option>@foreach($categories->where('active',true) as $c)<option value="{{ $c->id }}" @selected(old('category_id')==$c->id)>{{ $c->name }} ({{ $classificationNames->get($c->classification_id) ?? ($baseTypes[$c->classification] ?? $c->classification) }})</option>@endforeach</select></div>
                @endunless
                <div class="col-md-3"><label class="form-label">Cash / Bank account *</label><select class="form-select" name="account_id" required><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('account_id')==$a->id)>{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Amount (₹) *</label><input class="form-control" type="number" min="0.01" max="9999999999.99" step="0.01" name="amount" value="{{ old('amount') }}" required></div>
                @if($isOpening)
                    <div class="col-md-3"><label class="form-label">Balance side *</label><select class="form-select" name="side"><option value="debit" @selected(old('side')==='debit')>Debit — positive balance</option><option value="credit" @selected(old('side')==='credit')>Credit — negative balance</option></select></div>
                @else
                    <div class="col-md-3"><label class="form-label">Received from *</label><input class="form-control" name="received_from" maxlength="150" value="{{ old('received_from') }}" required></div>
                    <div class="col-md-3"><label class="form-label">Payment mode *</label><select class="form-select" name="mode">@foreach(['cash','upi','neft','rtgs','imps','cheque','bank_transfer','other'] as $mode)<option value="{{ $mode }}" @selected(old('mode')===$mode)>{{ strtoupper(str_replace('_',' ',$mode)) }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Bank reference / UTR</label><input class="form-control" name="bank_reference" maxlength="150" value="{{ old('bank_reference') }}"></div>
                @endif
                <div class="col-md-6"><label class="form-label">Remarks {{ $isOpening?'*':'' }}</label><textarea class="form-control" name="remarks" maxlength="2000" rows="2" @if($isOpening) required @endif>{{ old('remarks') }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Supporting document (PDF / image, max 10 MB)</label><input class="form-control" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp"></div>
                <div class="col-12"><button class="btn btn-primary">Submit for Approval</button></div>
            </div>
        </form>
    </div>
@endcan
<div class="card">
    <div class="card-header fw-bold">{{ $isOpening?'Opening Balance History':'Receipt Register' }}</div>
    <div class="table-responsive"><table class="table table-bordered table-striped align-middle mb-0">
        <thead><tr><th>Date / Reference</th><th>Account</th><th>Category / Party</th><th>Mode / UTR</th><th class="text-end">Amount</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                <td>{{ $row->entry_date }}<br><strong>{{ $row->reference }}</strong>@if($row->reverses_id)<div class="small">Reversal of record #{{ $row->reverses_id }}</div>@endif</td>
                <td>{{ $row->account_name }}</td>
                <td>{{ $row->category_name }}<div class="small">{{ $row->classification_name ?? ($baseTypes[$row->classification] ?? ucfirst($row->classification)) }} {{ $row->received_from }}</div><div class="small text-muted">{{ $row->remarks }}</div></td>
                <td>{{ $row->mode??'—' }}<div class="small">{{ $row->bank_reference }}</div></td>
                <td class="text-end">{{ $money($row->amount) }} {{ $row->side==='debit'?'Dr':'Cr' }}</td>
                <td><span class="badge bg-{{ $row->status==='posted'?'success':($row->status==='rejected'?'danger':'warning text-dark') }}">{{ ucfirst($row->status) }}</span>
                    @if($reversals->has($row->id))<div class="small">Reversal {{ $reversals[$row->id] }}</div>@endif
                    <div class="small text-muted">By #{{ $row->created_by }}@if($row->reviewed_by) · Reviewed #{{ $row->reviewed_by }}@endif</div>
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('accounts.cash-documents.print',$row->id) }}" target="_blank" rel="noopener">Print</a>
                        @if($row->document_path)<a class="btn btn-sm btn-outline-secondary" href="{{ route('accounts.cash-documents.document',$row->id) }}">File</a>@endif
                    </div>
                    @can('accounts.ledger.approve')
                        @if($row->status==='pending' && $row->created_by!=auth()->id())
                            <form class="mt-1" method="POST" action="{{ route('accounts.ledger.review',$row->journal_id) }}">@csrf<button class="btn btn-sm btn-success" name="decision" value="posted">Post</button> <button class="btn btn-sm btn-danger" name="decision" value="rejected">Reject</button></form>
                        @endif
                    @endcan
                    @can('accounts.ledger.create')
                        @if($row->status==='posted' && !$row->reverses_id && !$reversals->has($row->id))
                            <details class="mt-1"><summary class="small text-primary">Request reversal</summary>
                                <form method="POST" action="{{ route('accounts.cash-documents.reverse',$row->id) }}" class="mt-1">
                                    @csrf
                                    <input class="form-control form-control-sm mb-1" type="date" name="entry_date" aria-label="Reversal date" value="{{ $isOpening?$row->entry_date:$today }}" @if($isOpening) readonly @endif required>
                                    <input class="form-control form-control-sm mb-1" name="remarks" maxlength="2000" placeholder="Reason" required>
                                    <button class="btn btn-sm btn-outline-danger">Submit reversal</button>
                                </form>
                            </details>
                        @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">No records for selected dates.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection
