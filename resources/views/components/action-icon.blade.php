@props(['name'])
@switch($name)
@case('edit')
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
@break
@case('whatsapp')
<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
  <path d="M3.4 20.6L4.63 17.17A9 9 0 1 1 7.5 19.79Z" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
  <path fill="currentColor" d="M9.7 8.1h.7c.3 0 .5.2.6.5l.5 1.2c.1.3 0 .6-.2.8l-.7.6c.6 1.2 1.4 2.0 2.6 2.6l.6-.7c.2-.2.5-.3.8-.2l1.2.5c.3.1.5.3.5.6v.7c0 .9-.8 1.6-1.8 1.6-3.3-.3-5.7-2.7-6.0-6.0 0-1.0.7-1.6 1.6-1.6Z"/>
</svg>
@break
@case('print')
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
@break
@case('delete')
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
@break
@endswitch
