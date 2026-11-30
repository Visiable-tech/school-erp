@extends('layouts.admin')
@section('title','Stock Ledger')
@section('content')
<div class="container-fluid"><h3>Stock Register & Ledger</h3>@include('inventory.links')<div class="card card-body">@include('inventory.table'){{ $rows->links() }}</div></div>
@endsection
