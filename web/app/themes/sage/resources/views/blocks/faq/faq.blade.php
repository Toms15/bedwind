{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: FAQ
   *
   * Prepara i dati del blocco FAQ; il markup sta in modules/faq.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'questions' => ['repeater' => [
      'question' => 'text',
      'answer' => 'wysiwyg',
    ]],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.faq', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'questions' => $fields['questions'],
])
