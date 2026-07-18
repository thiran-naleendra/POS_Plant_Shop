<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Plant POS Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/plant-pos.css') }}" rel="stylesheet">
</head>
<body class="app-body">
    @php
        $menuItems = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'roles' => ['Admin', 'Manager', 'Cashier', 'Inventory Staff']],
            ['label' => 'Categories', 'route' => 'categories.index', 'active' => 'categories.*', 'roles' => ['Admin', 'Inventory Staff']],
            ['label' => 'Products', 'route' => 'products.index', 'active' => ['products.index', 'products.create', 'products.edit'], 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'Barcodes', 'route' => 'products.barcodes', 'active' => ['products.barcodes', 'products.barcode-labels'], 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'Inventory', 'route' => 'inventory.index', 'active' => 'inventory.*', 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'Suppliers', 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'Purchases', 'route' => 'purchases.index', 'active' => 'purchases.*', 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'POS', 'route' => 'pos.index', 'active' => 'pos.*', 'roles' => ['Admin', 'Cashier']],
            ['label' => 'Sales', 'route' => 'sales.index', 'active' => 'sales.*', 'roles' => ['Admin', 'Manager', 'Cashier']],
            ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'roles' => ['Admin', 'Manager', 'Inventory Staff']],
            ['label' => 'Settings', 'route' => 'settings.index', 'active' => 'settings.*', 'roles' => ['Admin']],
            ['label' => 'Users', 'route' => 'users.index', 'active' => 'users.*', 'roles' => ['Admin']],
        ];
    @endphp

    <div class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom">
            <h2 class="offcanvas-title h5 fw-bold" id="mobileSidebarLabel">Plant POS</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#mobileSidebar" aria-label="Close"></button>
        </div>
        <aside class="sidebar-inner">
            <a href="{{ route('dashboard') }}" class="sidebar-brand">
                <span class="brand-mark">P</span>
                <span>
                    <strong>Plant POS</strong>
                    <small>Inventory System</small>
                </span>
            </a>

            <nav class="sidebar-nav" aria-label="Main navigation">
                @foreach ($menuItems as $item)
                    @if (auth()->user()->hasRole($item['roles']))
                        <a href="{{ route($item['route']) }}" class="sidebar-link {{ request()->routeIs(...(array) $item['active']) ? 'active' : '' }}">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>
    </div>

    <div class="app-main">
        <nav class="navbar navbar-expand bg-white border-bottom sticky-top app-topbar">
            <div class="container-fluid">
                <button class="btn btn-outline-success d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
                    Menu
                </button>
                <div class="ms-2 ms-lg-0">
                    <span class="navbar-brand mb-0 h5">@yield('page-title', 'Dashboard')</span>
                </div>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <span class="d-none d-sm-inline text-secondary small">{{ auth()->user()->name }} · {{ auth()->user()->role }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">Logout</button>
                    </form>
                </div>
            </div>
        </nav>

        <main class="container-fluid py-4">
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
