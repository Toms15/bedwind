{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Testo e immagine
   *
   * Prepara i dati del blocco Testo e immagine; il markup sta in modules/text-image.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'text' => 'wysiwyg',
    'image' => 'image',
    'image_position' => 'select',
    'buttons' => ['repeater' => [
      'button' => 'link',
    ]],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.text-image', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'text' => $fields['text'],
  'image' => $fields['image'],
  'image_position' => $fields['image_position'],
  'buttons' => array_map(fn ($row) => $row['button'], $fields['buttons']),
])
