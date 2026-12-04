

@if(!request()->is('dashboard'))
    <header class="admin-header">
@else 
    <header class="admin-header" style="left:0;">
@endif

    <div class="container-fluid">

        <div class="d-flex
                    align-items-center
                    justify-content-between">

            <div class="d-flex align-items-center">

                <button
                    id="sidebarToggle"
                    class="btn btn-light me-3 d-lg-none">

                    <i class="bi bi-list"></i>

                </button>


                <div>

                    <div class="dropdown d-inline-block me-2">
<button class="btn btn-light dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-grid-3x3-gap-fill"></i> All Modules</button>
<div class="dropdown-menu shadow p-2" style="max-height:70vh;overflow-y:auto;min-width:260px">
<a class="dropdown-item" href="{{ route('modules.index') }}">View all modules</a><hr class="dropdown-divider">
@foreach(\App\Support\ModuleNavigation::entries(auth()->user()) as $entry)
<a class="dropdown-item" href="{{ route($entry['route']) }}"><i class="bi bi-{{ $entry['icon'] }} me-2"></i>{{ $entry['label'] }}</a>
@endforeach
</div></div>

                    <a href="{{ route(\App\Support\ModuleLanding::resolve(auth()->user())[0]) }}"><img src="/assets/images/header_logo.png" style="height:auto; width:30%"></a>

                    

                </div>

            </div>


            <div class="dropdown">

                <button
                    class="btn dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown">

                    <i class="bi bi-person-circle me-1"></i>

                    {{ auth()->user()?->name ?? 'ERP User' }}

                </button>


                <ul class="dropdown-menu dropdown-menu-end">

                    <li>

                        <span class="dropdown-item-text">

                            <small class="text-muted">
                                Role
                            </small>

                            <br>

                            <strong>
                                {{ auth()->user()?->getRoleNames()->implode(', ') ?? 'Guest' }}
                            </strong>

                        </span>

                    </li>


                    <li>
                        <hr class="dropdown-divider">
                    </li>


                    <li>

                        <form
                            method="POST"
                            action="{{ route('logout') }}">

                            @csrf

                            <button
                                type="submit"
                                class="dropdown-item text-danger">

                                <i class="bi bi-box-arrow-right me-2"></i>

                                Logout

                            </button>

                        </form>

                    </li>

                </ul>

            </div>

        </div>

    </div>

</header>