@csrf

<div class="form-group">
  <input id="sign-up-username"
         class="form-control form-control-lg"
         type="text"
         name="username"
         placeholder="{{ text('username_field') }}"
         value="{{ isset($oldUsername) ? $oldUsername : old('username') }}" required>
</div>

<div class="form-group">
  <input id="sign-up-email"
         class="form-control form-control-lg"
         type="text"
         name="email"
         placeholder="{{ text('email_field') }}"
         value="{{ isset($oldEmail) ? $oldEmail : old('email') }}" required>
</div>

<div class="form-group">
  <input id="sign-up-password"
         class="form-control form-control-lg"
         type="password"
         name="password"
         placeholder="{{ text('password_field') }}" required>
</div>

<button
        class="btn btn-lg btn-primary sign-btn pull-xs-right">
        {{ text('signup_btn') }}
</button>
