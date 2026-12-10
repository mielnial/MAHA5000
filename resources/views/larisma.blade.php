<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#092f72">
  <title>Larisma Laundry — Ruang Kerja</title>
  <link rel="stylesheet" href="{{ asset('style.css') }}?v=larisma-role-css-v17">
  <link rel="stylesheet" href="{{ asset('roles/depan/front.css') }}?v=4">
  <link rel="stylesheet" href="{{ asset('roles/belakang/back.css') }}?v=2">
  <link rel="stylesheet" href="{{ asset('roles/owner/owner.css') }}?v=2">
</head>
<body>
  <main id="app"></main>
  <div id="toast" class="toast" aria-live="polite"></div>
  <script src="{{ asset('roles/depan/front.js') }}?v=12"></script>
  <script src="{{ asset('roles/belakang/back.js') }}?v=8"></script>
  <script src="{{ asset('roles/owner/owner.js') }}?v=6"></script>
  <script src="{{ asset('app.js') }}?v=larisma-role-js-v12"></script>
</body>
</html>
