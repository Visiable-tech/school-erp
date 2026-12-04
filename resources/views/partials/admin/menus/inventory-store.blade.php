@if(collect(\App\Support\InventoryAccess::PERMISSIONS)->contains(fn($p)=>str_ends_with($p,'.view') && \App\Support\InventoryAccess::allows($p)) && \Illuminate\Support\Facades\Route::has('inventory-store.dashboard'))
@php
$entries=[['Inventory Dashboard','dashboard',null],['Item Master & Categories','master','items'],['Categories','master','categories'],['Store & Locations','master','locations'],['Material Requisition / Indent',null,null],['Purchase Management',null,null],['Goods Receipt (GRN)',null,null],['Stock Inward','stock','inward'],['Stock Outward / Issue','stock','outward'],['Stock Transfer','stock','transfer'],['Return & Replacement',null,null],['Uniform & Book Store / POS',null,null],['Stock Register & Ledger','ledger',null],['Fixed Asset Register',null,null],['Barcode / QR Tracking',null,null],['Stock Audit',null,null],['Asset Maintenance',null,null],['Reports','ledger',null],['Setup','master','vendors']];
@endphp
<div class="menu-title">Inventory &amp; Store Management</div>
<a data-bs-toggle="collapse" href="#inventoryStoreMenu" role="button" aria-expanded="true" class="active"><i class="bi bi-box-seam"></i><span class="flex-grow-1">Inventory &amp; Store Management</span><i class="bi bi-chevron-down"></i></a>
<div class="collapse show" id="inventoryStoreMenu"><div class="sidebar-submenu">
@foreach($entries as [$label,$route,$arg])
@if($route)
@continue(!\App\Support\InventoryAccess::page($route,$arg))
<a href="{{ route('inventory-store.'.$route,$arg?[$arg]:[]) }}" class="{{ $label!=='Reports' && request()->routeIs('inventory-store.'.$route) && (!$arg || request()->route('kind')===$arg || request()->route('type')===$arg) ? 'active':'' }}"><i class="bi bi-circle-fill" style="font-size:6px"></i> {{ $label }}</a>
@else
<span class="d-flex align-items-center gap-2 px-3 py-2" style="opacity:.55;font-size:.82rem;color:inherit" title="Not implemented yet"><i class="bi bi-circle" style="font-size:7px"></i>{{ $label }} <small class="ms-auto">Soon</small></span>
@endif
@endforeach
</div></div>
@endif
