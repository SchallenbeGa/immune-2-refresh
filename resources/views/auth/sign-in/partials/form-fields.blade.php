@csrf

<div class="form-group">
  <input type="text"
         id="sign-in-email"
         class="form-control form-control-lg"
         name="email"
         placeholder="{{ text('email_field') }}"
         value="{{ isset($oldEmail) ? $oldEmail : old('email') }}" required>
</div>

<div class="form-group">
  <input type="password"
         id="sign-in-password"
         class="form-control form-control-lg"
         name="password"
         placeholder="{{ text('password_field') }}" required>
</div>

<button class="btn btn-lg btn-primary sign-btn pull-xs-right">
  {{ text('signin_btn') }}
</button>
