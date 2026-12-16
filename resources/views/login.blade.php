@extends('layout')@section('title','Masuk')@section('content')
<div class="login-wrap">
  <div class="login-form">
    <div class="login-card">
      <div class="login-brand">
        <div class="login-logo"><i class="bi bi-heart-pulse-fill"></i></div>
        <div>
          <div class="fw-bold" style="color:var(--ink)">Klinik Sehat Bersama</div>
          <div class="small text-muted">Sistem Informasi Klinik</div>
        </div>
      </div>
      <h3 class="fw-bold mb-1" style="color:var(--ink)">Selamat datang 👋</h3>
      <p class="text-muted mb-4">Masuk untuk melanjutkan ke sistem.</p>
      @if($errors->any())<div class="alert alert-danger py-2"><i class="bi bi-x-circle-fill me-1"></i>{{ $errors->first() }}</div>@endif
      <form method="post" action="/login">@csrf
        <label class="form-label small fw-semibold">Email</label>
        <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-envelope"></i></span><input class="form-control" name="email" type="email" placeholder="nama@klinik.test" value="{{ old('email') }}" required autofocus></div>
        <label class="form-label small fw-semibold">Password</label>
        <div class="input-group mb-4"><span class="input-group-text"><i class="bi bi-lock"></i></span><input id="login-password" class="form-control" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required><button id="toggle-password" class="btn btn-outline-secondary" type="button" aria-label="Tampilkan password" aria-pressed="false" aria-controls="login-password"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Tampilkan password</span></button></div>
        <button class="btn btn-primary w-100 py-2">Masuk <i class="bi bi-arrow-right"></i></button>
      </form>
    </div>
  </div>
</div>
  <script>
    const passwordInput = document.getElementById('login-password');
    const passwordToggle = document.getElementById('toggle-password');

    passwordToggle?.addEventListener('click', () => {
      const shouldReveal = passwordInput.type === 'password';
      const label = shouldReveal ? 'Sembunyikan password' : 'Tampilkan password';

      passwordInput.type = shouldReveal ? 'text' : 'password';
      passwordToggle.setAttribute('aria-pressed', String(shouldReveal));
      passwordToggle.setAttribute('aria-label', label);
      passwordToggle.querySelector('.visually-hidden').textContent = label;
      passwordToggle.querySelector('i').className = shouldReveal ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  </script>
@endsection