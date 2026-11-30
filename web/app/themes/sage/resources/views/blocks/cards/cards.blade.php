{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Card
   *
   * Prepara i dati del blocco Card; il markup sta in modules/cards.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'intro' => 'textarea',
    'cards' => ['repeater' => [
      'title' => 'text',
      'text' => 'textarea',
      'image' => 'image',
      'link' => 'link',
    ]],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.cards', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'intro' => $fields['intro'],
  'cards' => $fields['cards'],
])
