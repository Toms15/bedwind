{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Call to action
   *
   * Prepara i dati del blocco Call to action; il markup sta in modules/cta.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'text' => 'textarea',
    'cta' => 'link',
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.cta', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'text' => $fields['text'],
  'cta' => $fields['cta'],
])
