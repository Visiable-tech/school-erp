<div class="menu-title">Library & Learning Resource Centre</div>
<a href="{{route('library-centre.dashboard')}}" class="{{request()->routeIs('library-centre.dashboard')?'active':''}}"><i class="bi bi-grid"></i> Library Dashboard</a>
@foreach(['books'=>'Catalogue & Book Master','copies'=>'Book Copies','categories'=>'Book Categories','loans'=>'Circulation (Issue / Return / Renew)','reservations'=>'Reservations & Waiting List','overdue'=>'Overdue Books'] as $key=>$label)<a href="{{route('library-centre.records',$key)}}" class="{{request()->route('kind')===$key?'active':''}}"><i class="bi bi-book"></i> {{$label}}</a>@endforeach
@foreach(['Library Committee','Librarian & Staff'] as $label)<div class="px-3 py-2 small text-white-50">{{$label}} (Pending)</div>@endforeach
@foreach(['policies'=>'Rules & Policies','reports'=>'Reports & Audit','locations'=>'Setup & Configuration'] as $key=>$label)<a href="{{route('library-centre.records',$key)}}" class="{{request()->route('kind')===$key?'active':''}}"><i class="bi bi-gear"></i> {{$label}}</a>@endforeach
<a href="{{route('library-centre.purchase.index')}}" class="{{request()->routeIs('library-centre.purchase.*')?'active':''}}"><i class="bi bi-cart"></i> Acquisition & Purchase</a>
<a href="{{route('library-centre.purchase.index')}}#periodicals"><i class="bi bi-newspaper"></i> Periodicals & Newspapers</a>

<a href="{{route('library-centre.activities.index')}}#sessions"><i class="bi bi-calendar"></i> Library Timetable</a>
<a href="{{route('library-centre.activities.index')}}#programmes"><i class="bi bi-book"></i> Reading Programme & Activities</a>
@if(\Illuminate\Support\Facades\Route::has('library-centre.digital.index'))<a href="{{route('library-centre.digital.index')}}" class="{{request()->routeIs('library-centre.digital.*')?'active':''}}"><i class="bi bi-laptop"></i> Digital Resources (e-Library)</a>@endif
