@props(['title', 'heading' => null, 'description' => null, 'breadcrumbs' => []])
@php
  $account = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<x-admin.head :title="$title" />
@stack('head')
</head>
<body class="ap">
<script>
try { if (localStorage.getItem('ap-sidebar') === 'closed') document.body.classList.add('is-collapsed'); } catch (error) {}
</script>
<a class="ap-skip" href="#ap-content">Skip to the page</a>
<div class="ap-progress" aria-hidden="true"></div>
<x-admin.sidebar />
<div class="ap-backdrop" data-menu-backdrop hidden></div>
<div class="ap-main">
  <header class="ap-topbar">
    <button type="button" class="ap-icon-btn" data-menu-toggle aria-controls="ap-sidebar" aria-expanded="false" aria-label="Menu">
      <i class="bi bi-list" aria-hidden="true"></i>
    </button>
    <form class="ap-search" role="search" method="get" action="{{ route('admin.search') }}">
      <i class="bi bi-search" aria-hidden="true"></i>
      <label class="ap-sr" for="ap-search">Search the admin panel</label>
      <input id="ap-search" type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Search products, orders, messages" autocomplete="off" maxlength="100" data-global-search>
      <kbd aria-hidden="true">/</kbd>
    </form>
    <div class="ap-topbar-end">
      <a class="ap-icon-btn ap-hide-mobile" href="{{ route('home') }}" target="_blank" rel="noopener" aria-label="View website in a new tab" title="View website">
        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
      </a>
      <details class="ap-account">
        <summary aria-label="Account menu for {{ $account?->name }}">
          <span class="ap-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $account?->name, 0, 1)) }}</span>
          <span class="ap-account-name">{{ $account?->name }}</span>
          <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </summary>
        <div class="ap-menu">
          <p class="ap-menu-head"><strong>{{ $account?->name }}</strong>{{ $account?->email }}</p>
          @if($account?->portal_role)
            <a href="{{ route('portal.home') }}"><i class="bi bi-people" aria-hidden="true"></i> Staff portal</a>
          @endif
          <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</button>
          </form>
        </div>
      </details>
    </div>
  </header>
  <main class="ap-content" id="ap-content" tabindex="-1">
    @if(! request()->routeIs('admin.dashboard'))
      <nav class="ap-crumbs" aria-label="Breadcrumb">
        <ol>
          <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
          @foreach($breadcrumbs as $label => $url)
            <li><a href="{{ $url }}">{{ $label }}</a></li>
          @endforeach
          <li aria-current="page">{{ $title }}</li>
        </ol>
      </nav>
    @endif
    <div class="ap-page-head">
      <div>
        <h1>{{ $heading ?? $title }}</h1>
        @if($description)<p>{{ $description }}</p>@endif
      </div>
      @isset($actions)<div class="ap-actions">{{ $actions }}</div>@endisset
    </div>
    @if(session('status'))<x-admin.alert tone="good">{{ session('status') }}</x-admin.alert>@endif
    @if(session('error'))<x-admin.alert tone="bad">{{ session('error') }}</x-admin.alert>@endif
    @if($errors->any())
      <x-admin.alert tone="bad">
        <strong>Please check the following:</strong>
        <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </x-admin.alert>
    @endif
    {{ $slot }}
  </main>
</div>
<dialog class="ap-dialog" id="ap-confirm" aria-labelledby="ap-confirm-title" aria-describedby="ap-confirm-text">
  <form method="dialog">
    <div class="ap-dialog-body">
      <h2 id="ap-confirm-title" data-confirm-title></h2>
      <p id="ap-confirm-text" data-confirm-text></p>
    </div>
    <div class="ap-dialog-foot">
      <button class="ap-btn" value="no" autofocus>Cancel</button>
      <button class="ap-btn ap-btn-danger" value="yes" data-confirm-accept>Delete</button>
    </div>
  </form>
</dialog>
<script src="{{ asset('assets/js/admin-panel.js') }}?v=5"></script>
@stack('scripts')
</body>
</html>
