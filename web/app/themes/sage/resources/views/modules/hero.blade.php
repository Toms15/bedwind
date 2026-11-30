{{--
  Modulo: Hero

  Markup del blocco Hero. I dati sono preparati in blocks/hero.

  Varianti di $layout:
  - laterale (default): testo e immagine in due colonne da lg, l'immagine sotto
    il testo su mobile; senza immagine il testo occupa tutta la riga;
  - sfondo: l'immagine copre tutta la sezione (object-cover), con un overlay
    scuro e il testo chiaro per il contrasto; senza immagine vale laterale.
    L'immagine è decorativa (alt vuoto: sotto l'overlay non porta contenuto) e
    il testo è sempre bianco: il colore del testo delle Impostazioni blocco
    viene ignorato (text-white sta sulla griglia, non sulla sezione, così lo
    stile inline della sezione non lo sovrascrive). Le spaziature sono solo
    quelle delle Impostazioni blocco; il modulo dà solo un'altezza minima.
  L'immagine è quella sopra la piega (eager): un solo Hero per pagina.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var string $text Testo del blocco (HTML del wysiwyg).
  @var int $image ID dell'immagine (0 se assente).
  @var 'laterale'|'sfondo'|'' $layout Layout dell'immagine.
  @var list<array{url: string, target: string, label: string}> $buttons Pulsanti validi.
--}}

@php($background = $layout === 'sfondo' && $image)

<x-block.section :section="$section" @class(['relative isolate' => $background])>
  @if ($background)
    <x-ui.image :id="$image" size="full" sizes="100vw" eager alt=""
      class="absolute inset-0 -z-20 size-full object-cover" />
    <div class="absolute inset-0 -z-10 bg-black-950/60" aria-hidden="true"></div>
  @endif

  <div
    {{-- blade-formatter-disable --}}
    @class([
      'grid items-center gap-10',
      'lg:grid-cols-2 lg:gap-16' => $image && ! $background,
      'min-h-[28rem] text-white md:min-h-[36rem]' => $background,
    ])
    {{-- blade-formatter-enable --}}>
    <div class="max-w-3xl">
      <x-ui.title :tag="$contents['title_tag']" class="text-4xl leading-tight font-bold text-balance md:text-5xl lg:text-6xl">
        {{ $title }}
      </x-ui.title>

      @if ($text)
        <div class="mt-6 text-lg md:text-xl space-y-4">
          {!! $text !!}
        </div>
      @endif

      @if ($buttons)
        <div class="mt-8 flex flex-wrap gap-4">
          @foreach ($buttons as $button)
            <x-ui.button :link="$button['url']" :target="$button['target']" :label="$button['label']" :type="$loop->first ? ($background ? 'white' : 'primary') : 'secondary'">
              {{ $button['label'] }}
            </x-ui.button>
          @endforeach
        </div>
      @endif
    </div>

    @if ($image && !$background)
      <x-ui.image :id="$image" eager sizes="(min-width: 64rem) 50vw, 100vw"
        class="aspect-4/3 h-auto w-full rounded-lg object-cover" />
    @endif
  </div>
</x-block.section>
