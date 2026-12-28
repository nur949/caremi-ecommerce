<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login | {{ setting('site_name', config('app.name', 'Skin Rosy')) }}</title>
@if ($fav = brand_favicon())<link rel="icon" type="image/png" href="{{ $fav }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --brand: #B23A5B;
  --brand-hover: #942B47;
  --brand-light: #F8DDE1;
  --brand-glow: rgba(178, 58, 91, 0.14);
  --ink: #3B1F2B;
  --ink-secondary: #52525B;
  --muted: #71717A;
  --bg: #FFF8F4;
  --card-bg: #FFFFFF;
  --border: #EDE8E3;
  --input-border: #E4E4E7;
  --input-bg: #FAFAFA;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  font-family: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: var(--bg);
  background-image: radial-gradient(circle at 50% 15%, rgba(248, 221, 225, 0.45) 0%, rgba(255, 248, 244, 0) 65%);
  padding: 24px 16px;
  color: var(--ink);
  -webkit-font-smoothing: antialiased;
}
.login-container {
  width: 100%;
  max-width: 440px;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.login-card {
  width: 100%;
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 40px 36px;
  box-shadow: 0 16px 40px -10px rgba(59, 31, 43, 0.08), 0 0 1px 1px rgba(237, 232, 227, 0.5);
}
@media (max-width: 480px) {
  .login-card {
    padding: 30px 22px;
    border-radius: 16px;
  }
}
.brand-header {
  text-align: center;
  margin-bottom: 26px;
}
.brand-logo-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  margin-bottom: 14px;
  transition: opacity .15s ease;
}
.brand-logo-link:hover {
  opacity: .88;
}
.brand-logo {
  height: 38px;
  width: auto;
  max-width: 220px;
  object-fit: contain;
}
.admin-badge {
  display: inline-block;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--brand);
  background: var(--brand-light);
  padding: 4px 12px;
  border-radius: 999px;
  margin-bottom: 12px;
}
.login-title {
  font-size: 23px;
  font-weight: 800;
  color: var(--ink);
  letter-spacing: -0.025em;
  line-height: 1.25;
  margin-bottom: 6px;
}
.login-sub {
  font-size: 13.5px;
  color: var(--muted);
  line-height: 1.5;
}
.alert {
  padding: 12px 14px;
  border-radius: 10px;
  font-size: 13px;
  margin-bottom: 18px;
  background: #FEF2F2;
  border: 1px solid #FECACA;
  color: #B91C1C;
  display: flex;
  align-items: flex-start;
  gap: 10px;
  line-height: 1.4;
}
.alert svg {
  flex-shrink: 0;
  margin-top: 1px;
}
.form-group {
  margin-bottom: 16px;
}
label.field-label {
  display: block;
  font-size: 12.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--ink);
  margin-bottom: 6px;
}
.input-wrap {
  position: relative;
}
.input-wrap .ic {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #9CA3AF;
  display: flex;
  align-items: center;
  pointer-events: none;
}
.input-wrap input {
  width: 100%;
  height: 48px;
  padding: 0 44px 0 42px;
  border: 1.5px solid var(--input-border);
  border-radius: 12px;
  font-size: 14.5px;
  font-family: inherit;
  color: #18181B;
  background: var(--input-bg);
  outline: none;
  transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
}
.input-wrap input::placeholder {
  color: #A1A1AA;
}
.input-wrap input:focus {
  border-color: var(--brand);
  background: #FFFFFF;
  box-shadow: 0 0 0 3.5px var(--brand-glow);
}
.toggle-pass {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: 0;
  color: #9CA3AF;
  cursor: pointer;
  padding: 6px;
  display: flex;
  align-items: center;
  border-radius: 6px;
  transition: color .15s ease;
}
.toggle-pass:hover {
  color: var(--ink);
}
.row-between {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 6px;
  margin-bottom: 22px;
  font-size: 13.5px;
}
.remember {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--ink-secondary);
  cursor: pointer;
  user-select: none;
  font-weight: 500;
}
.remember input[type="checkbox"] {
  width: 17px;
  height: 17px;
  accent-color: var(--brand);
  cursor: pointer;
  border-radius: 4px;
}
.forgot {
  color: var(--brand);
  font-weight: 600;
  text-decoration: none;
  font-size: 13px;
  transition: opacity .15s ease;
}
.forgot:hover {
  text-decoration: underline;
  opacity: 0.85;
}
.btn-signin {
  width: 100%;
  height: 50px;
  border: 0;
  border-radius: 12px;
  background: var(--brand);
  color: #FFFFFF;
  font-size: 15px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: background-color .15s ease, transform .1s ease, box-shadow .15s ease;
  box-shadow: 0 4px 14px rgba(178, 58, 91, 0.28);
}
.btn-signin:hover {
  background: var(--brand-hover);
  box-shadow: 0 6px 18px rgba(178, 58, 91, 0.38);
  transform: translateY(-1px);
}
.btn-signin:active {
  transform: translateY(0);
}
.auth-security-badge {
  margin-top: 22px;
  padding-top: 18px;
  border-top: 1px solid #F4F4F5;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 11.5px;
  font-weight: 600;
  color: #A1A1AA;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.auth-security-badge svg {
  color: #10B981;
}
.login-footer {
  margin-top: 24px;
  text-align: center;
  font-size: 12.5px;
  color: #8C7E83;
  line-height: 1.6;
}
.login-footer a {
  color: var(--ink);
  font-weight: 600;
  text-decoration: none;
  transition: color .15s ease;
}
.login-footer a:hover {
  color: var(--brand);
  text-decoration: underline;
}
</style>
</head>
<body>

<div class="login-container">
  <div class="login-card">
    <div class="brand-header">
      <a href="{{ url('/') }}" class="brand-logo-link" title="Visit {{ setting('site_name', 'Skin Rosy') }}">
        @php
          $logoUrl = logo_url() ?: asset('assets/branding/skinrosy-logo-horizontal.svg');
        @endphp
        <img src="{{ $logoUrl }}" alt="{{ setting('site_name', 'Skin Rosy') }}" class="brand-logo" width="188" height="38">
      </a>
      <div><span class="admin-badge">Admin Portal</span></div>
      <h1 class="login-title">Sign in to your account</h1>
      <p class="login-sub">Enter your credentials to access the admin panel</p>
    </div>

    @if(session('error'))
      <div class="alert">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('error') }}</span>
      </div>
    @endif
    @if($errors->any())
      <div class="alert">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <form action="{{ route('admin.login.submit') }}" method="POST">
      @csrf

      <div class="form-group">
        <label class="field-label" for="email">Email Address</label>
        <div class="input-wrap">
          <span class="ic">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          </span>
          <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="admin@skinrosy.com" required autofocus autocomplete="username">
        </div>
      </div>

      <div class="form-group">
        <label class="field-label" for="password">Password</label>
        <div class="input-wrap">
          <span class="ic">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
          <button type="button" class="toggle-pass" onclick="togglePass()" aria-label="Toggle password visibility">
            <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/></svg>
          </button>
        </div>
      </div>

      <div class="row-between">
        <label class="remember">
          <input type="checkbox" name="remember" value="1">
          <span>Remember me</span>
        </label>
        <a href="#" class="forgot" onclick="alert('Please contact the super administrator to reset your credentials.');return false">Forgot password?</a>
      </div>

      <button type="submit" class="btn-signin">
        <span>Sign In to Dashboard</span>
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
      </button>
    </form>

    <div class="auth-security-badge">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      <span>Encrypted & Authorized Access Only</span>
    </div>
  </div>

  <div class="login-footer">
    <p>{{ setting('site_name', 'Skin Rosy') }} &bull; Internal Administration &bull; {{ date('Y') }}</p>
    <p>Developed by <a href="https://github.com/nur949" target="_blank" rel="noopener">Nur</a></p>
  </div>
</div>

<script>
function togglePass(){
  const input = document.getElementById('password');
  const eye = document.getElementById('eye-icon');
  if (input.type === 'password') {
    input.type = 'text';
    eye.innerHTML = '<path d="M10.585 10.587a2 2 0 0 0 2.829 2.828"/><path d="M16.681 16.673a8.717 8.717 0 0 1 -4.681 1.327c-3.6 0 -6.6 -2 -9 -6c1.272 -2.12 2.712 -3.678 4.32 -4.674m2.86 -1.146a9.055 9.055 0 0 1 1.82 -.18c3.6 0 6.6 2 9 6c-.666 1.11 -1.379 2.067 -2.138 2.87"/><path d="M3 3l18 18"/>';
  } else {
    input.type = 'password';
    eye.innerHTML = '<path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/>';
  }
}
</script>
</body>
</html>