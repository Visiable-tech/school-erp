@extends('layouts.admin')
@section('title',$role ? 'Edit Role' : 'Add Role')
@section('content')
@php
$sections = [
 'Academic Management'=>['school','academic-year','wing','class','section','section-group','subject','class-subject','calendar'],
 'Admission Management'=>['admission'],
 'Front Office Management'=>['front-office','visitor'],
 'Student Information System'=>['student','promotion-status','tc'],
 'Accounts & Fee Management'=>['accounts','fee','finance','student-fee','bank-master','school-account','payment-mode','cheque','concession','composite-concession','fine-waiver','late-fee','misc-fee','optional-fee'],
 'Transport Management'=>['transport'],
 'Employee Information System'=>['employee','department','designation'],
 'HR & Payroll Management'=>['hr','payroll','salary','employee-attendance','employee-leave'],
 'Teacher Portal'=>['teacher'],
 'Inventory & Store Management'=>['inventory','inventory-store','stock'],
 'Library Management'=>['library','library-centre'],
 'Academic Coordinator'=>['academic-coordinator','coordinator','academic-task'],
 'Principal Portal'=>['principal','academic-analytics'],
 'System Administration'=>['access','user','role','permission','settings','audit'],
 'Other Permissions'=>[],
];
$grouped = array_fill_keys(array_keys($sections), []);
foreach ($permissions as $prefix=>$items) {
    $target='Other Permissions'; $best=0;
    foreach ($sections as $section=>$prefixes) foreach ($prefixes as $p) {
        if (($prefix===$p || str_starts_with($prefix,$p.'-')) && strlen($p)>$best) { $target=$section; $best=strlen($p); }
    }
    $grouped[$target][$prefix]=$items;
}
$chosen=(array) old('permissions', session()->hasOldInput('name') ? [] : $selected);
@endphp
<h4 class="mb-3">{{ $role ? 'Edit Role & Permissions' : 'Create Role' }}</h4>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $role ? route('access.roles.update',$role) : route('access.roles.store') }}" id="role-form">@csrf @if($role) @method('PUT') @endif
<div class="card mb-3"><div class="card-body"><label class="form-label" for="role-name">Role Name *</label><input id="role-name" class="form-control" name="name" value="{{ old('name',$role?->name) }}" required maxlength="125"></div></div>
<div class="card mb-3"><div class="card-body"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="mb-0">Module Permissions <span class="badge bg-secondary" id="permission-total"></span></h5><div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" id="expand-all">Expand all</button><button type="button" class="btn btn-sm btn-outline-secondary" id="collapse-all">Collapse all</button><button type="button" class="btn btn-sm btn-outline-success" id="select-all">Select all</button><button type="button" class="btn btn-sm btn-outline-danger" id="clear-all">Clear all</button></div></div><input class="form-control" id="permission-search" placeholder="Search modules, groups or permissions" aria-label="Search permissions"><small class="text-muted">Selections are retained when sections are collapsed or filtered. Bulk actions apply to all permissions in the selected section, including hidden results.</small></div></div>
@foreach($grouped as $section=>$groups)
@continue($section==='Other Permissions' && !$groups)
<details class="card mb-3 permission-section" data-section="{{ $section }}" @if(collect($groups)->flatten(1)->contains(fn($p)=>in_array($p->name,$chosen,true))) open @endif>
<summary class="card-header bg-light"><span class="d-inline-flex align-items-center flex-wrap gap-2"><strong>{{ $section }}</strong><span class="badge bg-secondary section-count"></span></span></summary>
<div class="card-body">
@if(!$groups)<p class="text-muted mb-0">No registered granular permissions. Existing role-based access rules remain in effect.</p>@else
<div class="form-check mb-3"><input type="checkbox" class="form-check-input section-check" id="section-{{ $loop->index }}"><label class="form-check-label" for="section-{{ $loop->index }}">Select all permissions in this module</label></div>
<div class="row g-3">
@foreach($groups as $prefix=>$items)
<div class="col-12 col-xl-6 permission-group" data-group="{{ $prefix }}"><div class="border rounded h-100 p-3"><div class="d-flex justify-content-between align-items-center gap-2 mb-2"><strong>{{ ucwords(str_replace('-',' ',$prefix)) }}</strong><label class="small"><input type="checkbox" class="form-check-input group-check"> All</label></div><div class="row g-2">
@foreach($items as $permission)
<div class="col-12 col-sm-6 permission-item" data-name="{{ $permission->name }}"><label class="form-check-label text-break"><input class="form-check-input permission-check me-1" type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name,$chosen,true))> {{ ucfirst(str_replace(['-','_'], ' ',str_contains($permission->name,'.') ? explode('.',$permission->name,2)[1] : $permission->name)) }}</label></div>
@endforeach
</div></div></div>
@endforeach
</div>@endif
</div></details>
@endforeach
<div id="no-results" class="alert alert-info" hidden>No matching permissions.</div>
<div class="card mt-3 mb-5"><div class="card-body d-flex gap-2"><button class="btn btn-primary">Save Role</button><a class="btn btn-outline-secondary" href="{{ route('access.roles.index') }}">Cancel</a></div></div>
</form>
<script>
(function(){
const form=document.getElementById('role-form'), sections=[...form.querySelectorAll('.permission-section')], checks=[...form.querySelectorAll('.permission-check')];
const update=(box,list)=>{if(!box)return;const n=list.filter(x=>x.checked).length;box.checked=list.length>0&&n===list.length;box.indeterminate=n>0&&n<list.length;};
function refresh(){sections.forEach(s=>{const list=[...s.querySelectorAll('.permission-check')];s.querySelector('.section-count').textContent=list.filter(x=>x.checked).length+' / '+list.length;s.querySelectorAll('.permission-group').forEach(g=>update(g.querySelector('.group-check'),[...g.querySelectorAll('.permission-check')]));update(s.querySelector('.section-check'),list);});document.getElementById('permission-total').textContent=checks.filter(x=>x.checked).length+' / '+checks.length;}
form.addEventListener('change',e=>{const t=e.target;if(t.matches('.section-check,.group-check')){t.closest(t.matches('.section-check')?'.permission-section':'.permission-group').querySelectorAll('.permission-check').forEach(c=>c.checked=t.checked);}refresh();});
function bulk(value){checks.forEach(c=>c.checked=value);refresh();}
document.getElementById('select-all').onclick=()=>{if(confirm('Select every registered permission for this role?'))bulk(true);};document.getElementById('clear-all').onclick=()=>{if(confirm('Clear every permission for this role?'))bulk(false);};
document.getElementById('expand-all').onclick=()=>sections.forEach(s=>s.open=true);document.getElementById('collapse-all').onclick=()=>sections.forEach(s=>s.open=false);
document.getElementById('permission-search').addEventListener('input',e=>{const q=e.target.value.trim().toLowerCase();let count=0;sections.forEach(s=>{const sm=s.dataset.section.toLowerCase().includes(q);let match=sm; s.querySelectorAll('.permission-group').forEach(g=>{const gm=sm||g.dataset.group.toLowerCase().includes(q);let found=gm;g.querySelectorAll('.permission-item').forEach(i=>{const visible=gm||i.dataset.name.toLowerCase().includes(q)||i.textContent.toLowerCase().includes(q);i.hidden=!visible;found=found||visible;});g.hidden=!found;match=match||found;});s.hidden=!match;if(match){count++;if(q)s.open=true;}});document.getElementById('no-results').hidden=count>0;});refresh();
})();
</script>
@endsection
