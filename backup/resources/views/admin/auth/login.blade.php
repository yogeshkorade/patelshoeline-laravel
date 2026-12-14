<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Patel Shoe Line</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/auth-brand.css') }}" rel="stylesheet">
</head>
<body class="auth-screen">
<div class="auth-shell">
    <div class="auth-panel">
        <div class="auth-brand">
            <img src="{{ asset('images/patel-shoe-line-logo.jpg') }}" alt="Patel Shoe Line" class="auth-logo">
            <p class="auth-eyebrow">Patel Shoe Line · Admin panel</p>
            <h1><i class="fa-solid fa-right-to-bracket"></i> Welcome back</h1>
            <p class="auth-copy">Sign in with email or mobile number.</p>
        </div>

        @if(session('success'))
            <div class="auth-alert ok">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="auth-alert err">{{ $errors->first() }}</div>
        @endif

        <div class="login-tabs" role="tablist">
            <button type="button" class="active" data-mode="email"><i class="fa-solid fa-envelope"></i> Email</button>
            <button type="button" data-mode="mobile"><i class="fa-solid fa-mobile-screen"></i> Mobile</button>
        </div>

        <form method="POST" action="{{ route('admin.login.post') }}" class="auth-form" id="adminLoginForm">
            @csrf
            <label>
                <span id="loginLabel">Email</span>
                <div class="input-icon">
                    <i class="fa-solid fa-envelope" id="loginIcon"></i>
                    <input type="text" name="login" id="loginInput" value="{{ old('login', 'admin@patelshoeline.com') }}" placeholder="you@email.com" required autofocus autocomplete="username">
                </div>
            </label>
            <label>
                <span>Password</span>
                <div class="input-icon">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" id="passwordInput" value="password" required autocomplete="current-password">
                    <button type="button" class="toggle-pass" data-target="passwordInput" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                </div>
            </label>
            <div class="auth-row">
                <label class="check"><input type="checkbox" name="remember"> Remember me</label>
                <a href="{{ route('admin.password.request') }}">Forgot password?</a>
            </div>
            <button type="submit" class="auth-btn"><i class="fa-solid fa-right-to-bracket"></i> Sign in</button>
        </form>
    </div>
</div>
<script>
(function(){
  const tabs = document.querySelectorAll('.login-tabs button');
  const input = document.getElementById('loginInput');
  const label = document.getElementById('loginLabel');
  const icon = document.getElementById('loginIcon');
  const old = @json(old('login'));
  function setMode(mode){
    tabs.forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    if (mode === 'mobile') {
      label.textContent = 'Mobile number';
      input.placeholder = '10-digit mobile';
      input.setAttribute('inputmode', 'numeric');
      icon.className = 'fa-solid fa-mobile-screen';
      if (!old) input.value = '';
    } else {
      label.textContent = 'Email';
      input.placeholder = 'you@email.com';
      input.removeAttribute('inputmode');
      icon.className = 'fa-solid fa-envelope';
      if (!old) input.value = 'admin@patelshoeline.com';
    }
    input.focus();
  }
  tabs.forEach(b => b.addEventListener('click', () => setMode(b.dataset.mode)));
  if (old && !String(old).includes('@')) setMode('mobile');

  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const el = document.getElementById(btn.dataset.target);
      if (!el) return;
      const show = el.type === 'password';
      el.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
    });
  });
})();
</script>
</body>
</html>
