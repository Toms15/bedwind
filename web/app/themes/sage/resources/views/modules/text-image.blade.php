{{--
  Modulo: Testo e immagine

  Markup del blocco Testo e immagine. I dati sono preparati in blocks/text-image.

  Testo e immagine in due colonne da lg; su mobile l'immagine va sotto il testo.
  $image_position sceglie il lato dell'immagine da lg: sinistra (default) o destra.
  Nel DOM il testo viene sempre prima, così l'ordine di lettura non cambia.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var string $text Testo del blocco (HTML del wysiwyg).
  @var int $image ID dell'immagine (0 se assente).
  @var 'sinistra'|'destra'|'' $image_position Lato dell'immagine.
  @var list<array{url: string, target: string, label: string}> $buttons Pulsanti validi.
--}}

<x-block.section :section="$section">
  <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
    <div>
      @if ($title)
        <x-ui.title :tag="$contents['title_tag']" class="mb-6 text-3xl leading-tight font-bold text-balance md:text-4xl">
          {{ $title }}
        </x-ui.title>
      @endif

      @if ($text)
        <div class="space-y-4">
          {!! $text !!}
        </div>
      @endif

      @if ($buttons)
        <div class="mt-8 flex flex-wrap gap-4">
          @foreach ($buttons as $button)
            <x-ui.button :link="$button['url']" :target="$button['target']" :label="$button['label']" :type="$loop->first ? 'primary' : 'secondary'">
              {{ $button['label'] }}
            </x-ui.button>
          @endforeach
        </div>
      @endif
    </div>

    @if ($image)
      <div @class([
          'lg:order-first' => $image_position !== 'destra',
          'lg:order-last' => $image_position === 'destra',
      ])>
        <x-ui.image :id="$image" sizes="(min-width: 64rem) 50vw, 100vw"
          class="aspect-4/3 h-auto w-full rounded-lg object-cover" />
      </div>
    @endif
  </div>
</x-block.section>
