{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Separatore
   *
   * Prepara i dati del blocco Separatore; il markup sta in modules/divider.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'style' => 'select',
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.divider', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'style' => $fields['style'],
])
