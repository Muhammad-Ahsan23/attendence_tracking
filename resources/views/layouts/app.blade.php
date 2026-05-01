<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AttendanceIQ') — AttendanceIQ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="{{ auth()->user()?->isAdmin() ? 'is-admin' : 'is-employee' }}">

{{-- Sidebar --}}
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-fingerprint"></i></div>
        <div class="brand-text">
            <span class="brand-name">AttendanceIQ</span>
            <span class="brand-role">{{ auth()->user()?->isAdmin() ? 'Admin Panel' : 'Employee Portal' }}</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        @if(auth()->user()?->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fas fa-chart-line"></i> <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.attendance.index') }}" class="nav-item {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                <i class="fas fa-calendar-check"></i> <span>Attendance</span>
                @php $pending = \App\Models\Attendance::pending()->count(); @endphp
                @if($pending > 0)
                    <span class="badge-pill">{{ $pending }}</span>
                @endif
            </a>
            <a href="{{ route('admin.attendance.pending') }}" class="nav-item {{ request()->routeIs('admin.attendance.pending') ? 'active' : '' }}">
                <i class="fas fa-clock"></i> <span>Pending Reasons</span>
            </a>
            <a href="{{ route('admin.teams.index') }}" class="nav-item {{ request()->routeIs('admin.teams.*') ? 'active' : '' }}">
                <i class="fas fa-users"></i> <span>Teams</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="fas fa-id-badge"></i> <span>Employees</span>
            </a>
            <a href="{{ route('admin.holidays.index') }}" class="nav-item {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}">
                <i class="fas fa-umbrella-beach"></i> <span>Holidays</span>
            </a>
        @else
            <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-home"></i> <span>My Dashboard</span>
            </a>
            <a href="{{ route('attendance.history') }}" class="nav-item {{ request()->routeIs('attendance.history') ? 'active' : '' }}">
                <i class="fas fa-history"></i> <span>My Attendance</span>
            </a>
        @endif
            <a href="{{ route('admin.settings.index') }}" class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i class="fas fa-cog"></i> <span>Office Settings</span>
            </a>
        </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">{{ substr(auth()->user()->name, 0, 1) }}</div>
            <div class="user-info">
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-team">{{ auth()->user()->team?->name ?? 'No Team' }}</div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
</aside>

{{-- Main content --}}
<main class="main-content">
    <header class="top-bar">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <div class="top-bar-title">@yield('page-title', 'Dashboard')</div>
        <div class="top-bar-right">
            <div class="live-time" id="liveTime"></div>
        </div>
    </header>

    <div class="page-body">
        {{-- Flash messages --}}
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
                <button onclick="this.parentElement.remove()" class="alert-close">×</button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                <button onclick="this.parentElement.remove()" class="alert-close">×</button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                <button onclick="this.parentElement.remove()" class="alert-close">×</button>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<script>
    // Live clock
    function updateTime() {
        const now = new Date();
        document.getElementById('liveTime').textContent = now.toLocaleTimeString('en-PK', {
            hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
        });
    }
    setInterval(updateTime, 1000);
    updateTime();

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
    }

    // Auto-dismiss alerts after 5s
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(el => el.remove());
    }, 5000);
</script>
@stack('scripts')
</body>
</html>
