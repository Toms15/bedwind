{{-- blade-formatter-disable --}}
@php
  /**
   * Block Name: Only text
   *
   * Prepara i dati del blocco Only text; il markup sta in modules/only-text.
   * data() dà la sezione di blocco e la convenzione dei titoli; titolo, testo
   * e pulsanti sono campi del blocco, letti con BlockFields::read(). I pulsanti
   * sono le righe del repeater con un link valido, già normalizzato.
   */

  $data = \App\Blocks\BlockRenderer::data($block);
  $fields = \App\Blocks\BlockFields::read([
    'title' => 'text',
    'content' => 'wysiwyg',
    'buttons' => ['repeater' => ['button' => 'link']],
  ]);
@endphp
{{-- blade-formatter-enable --}}

@include('modules.only-text', [
  'section' => $data['section'],
  'contents' => $data['contents'],
  'title' => $fields['title'],
  'content' => $fields['content'],
  'buttons' => array_map(fn ($row) => $row['button'], $fields['buttons']),
])
