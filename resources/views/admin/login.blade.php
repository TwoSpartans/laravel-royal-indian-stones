<!DOCTYPE html>
<html lang="en">
<head>
<x-admin.head title="Sign in" />
</head>
<body class="ap">
<main class="ap-login">
  <div class="ap-login-form">
    <a href="{{ route('home') }}"><img src="{{ asset('assets/img/royal-indian-stones-logo.png') }}" width="2500" height="260" alt="Royal Indian Stones website"></a>
    <h1>Sign in to the admin panel</h1>
    <form method="post" action="{{ route('admin.login.store') }}">
      @csrf
      <x-admin.field label="Email" name="email" id="email">
        <input class="ap-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
      </x-admin.field>
      <x-admin.field label="Password" name="password" id="password">
        <div class="ap-password">
          <input class="ap-input" id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
          <button type="button" data-show-password aria-controls="password" aria-pressed="false">Show</button>
        </div>
      </x-admin.field>
      <label class="ap-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in on this device</label>
      <button type="submit" class="ap-btn ap-btn-primary">Sign in</button>
    </form>
  </div>
  <div class="ap-login-photo"><img src="{{ asset('assets/img/slide/slide-3.jpg') }}" alt=""></div>
</main>
<script src="{{ asset('assets/js/admin-panel.js') }}?v=5"></script>
</body>
</html>
