<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DataLens')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --dl-bg: #14151a;
            --dl-surface: #1e2028;
            --dl-surface-hover: #252833;
            --dl-border: #2c303d;
            --dl-text: #f1f5f9;
            --dl-muted: #8b92a5;
            --dl-purple: #8b5cf6;
            --dl-cyan: #38bdf8;
        }
        body {
            background-color: var(--dl-bg);
            color: var(--dl-text);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }
        .dl-navbar {
            background-color: var(--dl-surface);
            border-bottom: 1px solid var(--dl-border);
            padding: 0.75rem 0;
        }
        .dl-brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--dl-purple), var(--dl-cyan));
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
        }
        .dl-nav-link {
            color: var(--dl-muted);
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.45rem 1rem !important;
            border-radius: 8px;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }
        .dl-nav-link:hover {
            color: var(--dl-text);
            background-color: rgba(255, 255, 255, 0.03);
        }
        .dl-nav-link.active {
            color: var(--dl-text);
            background-color: #252833;
            border-color: #3b4052;
        }
        .dl-breadcrumb-bar {
            background-color: #181920;
            border-bottom: 1px solid var(--dl-border);
            padding: 0.6rem 0;
            font-size: 0.8rem;
            color: var(--dl-muted);
        }
        .dl-card {
            background-color: var(--dl-surface);
            border: 1px solid var(--dl-border);
            border-radius: 14px;
            transition: border-color 0.2s ease;
        }
        .dl-card:hover {
            border-color: #3a3f50;
        }
        .dl-badge-trend {
            background-color: rgba(16, 185, 129, 0.12);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .dl-btn-outline {
            background-color: #232631;
            border: 1px solid #363b4c;
            color: var(--dl-text);
            font-size: 0.85rem;
            font-weight: 500;
            padding: 0.45rem 0.95rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .dl-btn-outline:hover {
            background-color: #2d3140;
            border-color: #4b5268;
            color: #fff;
        }
        .dl-metric-item {
            border-left: 3px solid var(--dl-cyan);
            padding-left: 0.85rem;
        }
        .dl-metric-item.purple {
            border-left-color: var(--dl-purple);
        }
        .dl-table-wrapper {
            background-color: var(--dl-surface);
            border: 1px solid var(--dl-border);
            border-radius: 14px;
            overflow: hidden;
        }
        .dl-search-input {
            background-color: #16181f;
            border: 1px solid var(--dl-border);
            color: var(--dl-text);
            font-size: 0.85rem;
            border-radius: 8px;
        }
        .dl-search-input:focus {
            background-color: #16181f;
            border-color: var(--dl-purple);
            color: var(--dl-text);
            box-shadow: none;
        }
        .dl-table {
            margin-bottom: 0;
            color: var(--dl-text);
            font-size: 0.85rem;
        }
        .dl-table thead th {
            background-color: #191b22;
            color: var(--dl-muted);
            font-weight: 600;
            font-size: 0.78rem;
            border-bottom: 1px solid var(--dl-border);
            padding: 0.85rem 1rem;
        }
        .dl-table tbody td {
            background-color: var(--dl-surface);
            border-bottom: 1px solid var(--dl-border);
            padding: 0.9rem 1rem;
            vertical-align: middle;
        }
        .dl-table tbody tr:hover td {
            background-color: var(--dl-surface-hover);
        }
        .dl-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #ec4899);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: #fff;
        }
    </style>
</head>
<body>

    @auth
    <nav class="navbar navbar-expand-lg dl-navbar">
        <div class="container-fluid px-4">
            <a class="navbar-brand d-flex align-items-center gap-2 me-4" href="{{ route('dashboard') }}">
                <span class="dl-brand-icon"><i class="bi bi-layers-half"></i></span>
                <span class="fw-bold fs-6 text-white">DataLens</span>
            </a>

            <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#dlNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="dlNav">
                <ul class="navbar-nav me-auto gap-1 my-2 my-lg-0">
                    <li class="nav-item">
                        <a class="nav-link dl-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link dl-nav-link {{ request()->routeIs('datasets.*') ? 'active' : '' }}" href="{{ route('dashboard') }}#datasets-section">
                            Datasets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link dl-nav-link {{ request()->routeIs('analyses.*') ? 'active' : '' }}" href="{{ route('analyses.index') }}">
                            Analysis
                        </a>
                    </li>
                    @if(auth()->user()->isAdmin())
                    <li class="nav-item">
                        <a class="nav-link dl-nav-link {{ request()->routeIs('admin.logs') ? 'active' : '' }}" href="{{ route('admin.logs') }}">
                            Activity Logs
                        </a>
                    </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="dl-avatar">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="lh-sm d-none d-sm-block">
                            <div class="fw-semibold text-white" style="font-size: 0.85rem;">{{ auth()->user()->name }}</div>
                            <div style="font-size: 0.72rem; color: var(--dl-muted);">
                                {{ auth()->user()->isAdmin() ? 'Administrator' : 'Data Analyst' }}
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="m-0 ms-1">
                        @csrf
                        <button type="submit" class="btn btn-sm dl-btn-outline" title="Logout">
                            <i class="bi bi-box-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="dl-breadcrumb-bar">
        <div class="container-fluid px-4 d-flex align-items-center gap-2">
            <span>Dashboard</span>
            <i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>
            <span>DataLens</span>
            <i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>
            <span class="text-white fw-medium">@yield('breadcrumb', 'Overview')</span>
        </div>
    </div>
    @endauth

    <main class="container-fluid px-4 py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @stack('scripts')
</body>
</html>