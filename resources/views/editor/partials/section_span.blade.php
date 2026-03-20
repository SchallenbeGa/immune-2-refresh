<span class="editable flex-grow-1 truncate-text"
      hx-get="{{ route('htmx.section.rename', $section) }}"
      hx-target="this"
      hx-swap="outerHTML"
      style="cursor:pointer;">
      <img class="span_edit inline" src="/assets/images/section.svg"> {{ $section->name }}
</span>
    