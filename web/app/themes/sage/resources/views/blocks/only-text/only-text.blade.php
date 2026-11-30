{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Only text
   *
   * Prepara i dati del blocco Only text; il markup sta in modules/only-text.
   * Only text usa solo i campi delle Impostazioni blocco, letti da data().
   */

  $data = \App\Blocks\BlockRenderer::data($block);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.only-text', [
  'settings' => $data['settings'],
  'section_style' => $data['section_style'],
  'contents' => $data['contents'],
  'spacings' => $data['spacings'],
  'buttons' => $data['contents']['buttons'],
])
