<ul class="nav nav-pills mb-4 flex-wrap">
    @foreach ([
        'admin.dashboard' => 'Dashboard',
        'admin.agenda'    => 'Agenda',
        'admin.citas'     => 'Citas',
        'admin.usuarios'  => 'Usuarios',
        'admin.horarios'  => 'Horarios',
        'admin.reportes'  => 'Reportes',
        'servicios.index' => 'Servicios',
    ] as $ruta => $texto)
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs($ruta) ? 'active' : '' }}" href="{{ route($ruta) }}">{{ $texto }}</a>
        </li>
    @endforeach
</ul>