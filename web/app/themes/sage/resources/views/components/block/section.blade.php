{{--
  Componente sezione di blocco: l'elemento più esterno del template di modulo.

  Uso: <x-block.section :section="$section">…</x-block.section>

  Props:
  - section (array)     Attributi della sezione di blocco preparati da
                        BlockRenderer::data() (App\Blocks\BlockSection):
                        id, class, style. Un id o uno style vuoti ('') non sono
                        emessi; un id "0" sì.
  - container (bool)    Avvolge il contenuto in div.container.mx-auto.px-6.3xl:px-0
                        (default true); con :container="false" il contenuto sta
                        direttamente nella <section> (es. layout a tutta larghezza).

  Gli attributi extra vengono uniti alla <section>: una class si somma alle
  classi della sezione, data-* e gli altri passano invariati. id e style sono
  gestiti dal componente (dalle Impostazioni blocco): passati dall'esterno
  vengono ignorati.
--}}
{{-- blade-formatter-disable --}}
@props([
  'section' => [],
  'container' => true,
])

@php
  $attributes = $attributes
    ->except(['id', 'style'])
    ->class([(string) ($section['class'] ?? '')])
    ->merge(array_filter([
      'id' => (string) ($section['id'] ?? ''),
      'style' => (string) ($section['style'] ?? ''),
    ], fn (string $value) => $value !== ''));
@endphp
{{-- blade-formatter-enable --}}

<section {{ $attributes }}>
  @if ($container)
    <div class="container mx-auto px-6 3xl:px-0">
      {{ $slot }}
    </div>
  @else
    {{ $slot }}
  @endif
</section>
