{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Galleria
   *
   * Prepara i dati del blocco Galleria; il markup sta in modules/gallery.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'images' => 'gallery',
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.gallery', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'images' => $fields['images'],
])
