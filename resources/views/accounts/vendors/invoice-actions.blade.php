@can('accounts.vendor.invoice')
@if((in_array($b->status,['pending','approved']) && (float)$b->paid===0.0) || $b->status==='paid')
<details class="my-2"><summary class="btn btn-sm btn-outline-primary">{{ $b->status==='paid'?'Modify Date':'Edit' }}</summary>
<form method="POST" action="{{ route('accounts.vendors.invoice.update',$b->id) }}">@csrf @method('PUT')
@if($b->status!=='paid')
<label>Academic year</label><select name="academic_year_id" class="form-select" required>@foreach($years as $y)<option value="{{ $y->id }}" @selected($b->academic_year_id==$y->id)>{{ $y->name ?? $y->start_date }}</option>@endforeach</select>
<label>Invoice number</label><input class="form-control" name="invoice_number" value="{{ $b->invoice_number }}" required>
<label>Amount</label><input class="form-control" type="number" min="0.01" step="0.01" name="amount" value="{{ $b->amount }}" required>
<label>Description</label><textarea class="form-control" name="description" required>{{ $b->description }}</textarea>
@if($b->status==='approved')<label>Expense / asset ledger (select explicitly)</label><select name="expense_account_id" class="form-select" required><option value="">Select ledger</option>@foreach($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select>@endif
@endif
<label>Invoice date</label><input class="form-control" type="date" name="invoice_date" value="{{ $b->invoice_date }}" required>
<label>Due date</label><input class="form-control" type="date" name="due_date" value="{{ $b->due_date }}" required>
<button class="btn btn-sm btn-success mt-2">Save changes</button></form></details>
@if($b->status!=='paid')<form method="POST" action="{{ route('accounts.vendors.invoice.delete',$b->id) }}" onsubmit="return confirm('Delete this unpaid invoice? Posted accounting will be reversed.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger mb-2">Delete</button></form>@endif
@endif
@endcan
