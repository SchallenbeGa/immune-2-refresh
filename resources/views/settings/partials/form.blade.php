<div class="form-wrapper">
  <form
  class="justify-item-center"
    action="/settings"
    method="POST"
    hx-post="/htmx/settings"
    id="settings-form"
    @if (isset($oob_swap) && $oob_swap)
      hx-swap-oob="true"
    @endif
  >
    @csrf

    <div class="form-card">
      <h2>{{ text('settings_title') }}</h2>
      <div id="settings-form-message"

@if (isset($oob_swap) && $oob_swap)
  hx-swap-oob="true"
@endif
>
@include('components.form-success-message')
</div>
      <div class="form-grid">
        <div class="form-col">
          <label for="image">{{ text('settings_image_title') }}</label>
          <input type="text" id="image" name="image" placeholder="{{ text('settings_image_placeholder') }}" value="{{ $user->image }}">
         <!-- Profile Image Preview -->
  <div class="image-preview">
    <img id="profile-preview" 
         src="{{ $user->image }}" 
         alt="Profile Preview" 
       style="display:{{ $user->image ? 'block' : 'none' }}">
  </div>
        </div>

        <div class="form-col">
          <label for="name">{{ text('settings_name_title') }}</label>
          <input type="text" id="name" name="name" placeholder="{{ text('settings_name_placeholder') }}" value="{{ $user->name }}">
        </div>

        <div class="form-col full-width">
          <label for="bio">{{ text('settings_bio_title') }}</label>
          <textarea id="bio" name="bio" rows="6" placeholder="{{ text('settings_bio_placeholder') }}">{{ $user->bio }}</textarea>
        </div>

        <div class="form-col">
          <label for="email">{{ text('settings_email_title') }}</label>
          <input type="email" id="email" name="email" placeholder="{{ text('settings_email_placeholder') }}" value="{{ $user->email }}">
        </div>

        <div class="form-col">
          <label for="password">{{ text('settings_password_title') }}</label>
          <input type="password" id="password" name="password" placeholder="{{ text('settings_password_placeholder') }}">
        </div>

        <div class="form-col">
          <label for="theme">{{ text('settings_theme_title') }}</label>
          <select id="theme" name="theme" onchange="switchBaseTheme(this.value)">
          <option value="v0" {{ Auth::user()->preferences['theme'] ?? '' === 'v0' ? 'selected' : '' }}>v0</option>
          <option value="v1" {{ Auth::user()->preferences['theme'] ?? '' === 'v1' ? 'selected' : '' }}>v1</option>
          <option value="v2" {{ Auth::user()->preferences['theme'] ?? '' === 'v2' ? 'selected' : '' }}>v2</option>
   </select>
        </div>

        <div class="form-col">
          <label for="font_size">{{ text('settings_font_size_title') }}</label>
          <select id="font_size" name="font_size">
            <option value="14px" {{ ($user->preferences['font_size'] ?? '16px') === '14px' ? 'selected' : '' }}>{{ text('settings_font_small') }}</option>
            <option value="16px" {{ ($user->preferences['font_size'] ?? '16px') === '16px' ? 'selected' : '' }}>{{ text('settings_font_medium') }}</option>
            <option value="18px" {{ ($user->preferences['font_size'] ?? '16px') === '18px' ? 'selected' : '' }}>{{ text('settings_font_large') }}</option>
          </select>
        </div>

        <div class="form-col full-width text-right">
          <button class="btn" type="submit">{{ text('settings_update_btn') }}</button>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
document.getElementById('image').addEventListener('input', function(e) {
    const url = e.target.value.trim();
    const preview = document.getElementById('profile-preview');
    
    if (url) {
        preview.src = url;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
});
document.getElementById('font_size').addEventListener('change', function(e) {
    const newSize = e.target.value;
    document.documentElement.style.setProperty('--font-size', newSize);
    document.body.style.fontSize = newSize;
});
</script>