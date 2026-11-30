{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Hero
   *
   * Prepara i dati del blocco Hero; il markup sta in modules/hero.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'text' => 'wysiwyg',
    'image' => 'image',
    'layout' => 'select',
    'buttons' => ['repeater' => [
      'button' => 'link',
    ]],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.hero', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'text' => $fields['text'],
  'image' => $fields['image'],
  'layout' => $fields['layout'],
  'buttons' => array_map(fn ($row) => $row['button'], $fields['buttons']),
])
