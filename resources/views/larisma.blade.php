<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#092f72">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Larisma Laundry — Ruang Kerja</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo-larisma.jpg') }}">
  <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-theme-v9">
  <link rel="stylesheet" href="{{ asset('roles/depan/front.css') }}?v=41">
  <link rel="stylesheet" href="{{ asset('roles/belakang/back.css') }}?v=12">
  <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}?v=9">
  @php
    $larismaUser = auth()->user();
    $larismaRole = $larismaUser?->peran === 'owner'
      ? 'owner'
      : session('work_area');
    $larismaView = match (true) {
      request()->routeIs('depan.orders') => 'orders',
      request()->routeIs('depan.cashier') => 'cashier',
      request()->routeIs('belakang.operations') => 'operations',
      request()->routeIs('belakang.stok.index') => 'stock',
      request()->routeIs('owner.transactions') => 'transactions',
      request()->routeIs('owner.expenses') => 'stock',
      request()->routeIs('owner.reports') => 'reports',
      request()->routeIs('owner.staff') => 'staff',
      default => 'home',
    };
    $larismaViewUrls = match ($larismaRole) {
      'back' => [
        'home' => route('belakang.home'),
        'operations' => route('belakang.operations'),
        'stock' => route('belakang.stok.index'),
      ],
      'owner' => [
        'home' => route('owner.dashboard'),
        'transactions' => route('owner.transactions'),
        'stock' => route('owner.expenses'),
        'reports' => route('owner.reports'),
        'staff' => route('owner.staff'),
      ],
      default => [
        'home' => route('depan.home'),
        'orders' => route('depan.orders'),
        'cashier' => route('depan.cashier'),
      ],
    };

    $larismaContext = [
      'user' => $larismaUser && in_array($larismaRole, ['front', 'back', 'owner'], true)
        ? [
            'name' => (string) $larismaUser->nama,
            'username' => (string) $larismaUser->username,
            'role' => $larismaRole,
          ]
        : null,
      'initialView' => $larismaView,
      'viewUrls' => $larismaViewUrls,
      'assetBase' => asset('/'),
      'logoutUrl' => route('logout'),
      'workAreaUrl' => route('work-area.choose'),
      'csrfToken' => csrf_token(),
      'profileUpdateUrl' => route('profile.update'),
      'backupExportUrl' => route('backup.export'),
      'backupImportUrl' => route('backup.import'),
      'operationsDataUrl' => route('belakang.operasional.data'),
      'orderStatusUrl' => route('belakang.pesanan.status', ['id' => '__ORDER_ID__']),
      'stockHistoryUrl' => route('belakang.stok.riwayat'),
      'stockCatalogUrl' => route('belakang.stok.katalog.store'),
      'stockCatalogItemUrl' => route('belakang.stok.katalog.update', ['barang' => '__ITEM_ID__']),
    ];
  @endphp
  <script>
    window.LarismaLaravel = {{ Illuminate\Support\Js::from($larismaContext) }};
  </script>
</head>
<body>
  <main id="app"></main>
  <div id="toast" class="toast" aria-live="polite"></div>
  <script src="{{ asset('roles/depan/front.js') }}?v=26"></script>
  <script src="{{ asset('roles/belakang/back.js') }}?v=18"></script>
  <script src="{{ asset('roles/owner/owner.js') }}?v=6"></script>
  <script src="{{ asset('app.js') }}?v=larisma-auth-app-2"></script>
</body>
</html>
