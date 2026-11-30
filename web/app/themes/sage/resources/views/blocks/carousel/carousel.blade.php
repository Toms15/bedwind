{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Carosello
   *
   * Prepara i dati del blocco Carosello; il markup sta in modules/carousel.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'slides' => ['repeater' => [
      'image' => 'image',
      'title' => 'text',
      'text' => 'textarea',
      'link' => 'link',
    ]],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.carousel', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'slides' => $fields['slides'],
])
