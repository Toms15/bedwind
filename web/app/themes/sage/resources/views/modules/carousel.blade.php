{{--
  Modulo: Carosello

  Markup del blocco Carosello. I dati sono preparati in blocks/carousel.

  Carosello Swiper (blocks/carousel/view.js e style.css): una slide su mobile,
  due da md, tre da lg. Ogni istanza è indipendente: view.js inizializza ogni
  [data-block="carousel"] cercando i propri pulsanti e la propria paginazione
  dentro la sezione. I messaggi di accessibilità di Swiper arrivano da qui
  (data-messages, con %1$s e %2$s al posto dei segnaposto di Swiper), così
  sono tradotti come le altre stringhe del tema. Senza JS le slide restano in
  fila e si vede la prima.
  Il titolo di ogni slide è un livello sotto il titolo del blocco (next_heading),
  oppure prende title_tag se il blocco non ha un titolo.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var list<array{image: int, title: string, text: string, link: array{url: string, target: string, label: string}|null}> $slides Slide (le righe vuote sono scartate).
--}}

{{-- blade-formatter-disable --}}
@php
  // Messaggi del modulo A11y di Swiper, letti da view.js (data-messages).
  $messages = [
    'prev' => __('Slide precedente', 'sage'),
    'next' => __('Slide successiva', 'sage'),
    'first' => __('Questa è la prima slide', 'sage'),
    'last' => __('Questa è l\'ultima slide', 'sage'),
    /* translators: %1$s: numero della slide. */
    'bullet' => __('Vai alla slide %1$s', 'sage'),
    /* translators: 1: numero della slide, 2: numero totale delle slide. */
    'slide' => _x('%1$s di %2$s', 'etichetta di una slide', 'sage'),
    'carousel' => _x('carosello', 'ruolo ARIA del blocco', 'sage'),
    'item' => _x('slide', 'ruolo ARIA di una slide', 'sage'),
  ];
@endphp
{{-- blade-formatter-enable --}}

<x-block.section :section="$section" data-block="carousel" :data-messages="wp_json_encode($messages)">
  @if ($title || count($slides) > 1)
    <div class="mb-8 flex items-end justify-between gap-6">
      @if ($title)
        <x-ui.title :tag="$contents['title_tag']" class="text-3xl leading-tight font-bold text-balance md:text-4xl">
          {{ $title }}
        </x-ui.title>
      @endif

      @if (count($slides) > 1)
        <x-content.carousel-navigation id="carousel" tone="solid" class="ml-auto shrink-0" />
      @endif
    </div>
  @endif

  @if ($slides)
    <div class="swiper">
      <div class="swiper-wrapper">
        @foreach ($slides as $item)
          <div class="swiper-slide flex h-auto flex-col">
            <x-ui.image :id="$item['image']" size="medium_large"
              sizes="(min-width: 64rem) 33vw, (min-width: 48rem) 50vw, 100vw"
              class="aspect-4/3 h-auto w-full rounded-lg object-cover" />

            @if ($item['title'] || $item['text'] || $item['link'])
              <div class="flex flex-1 flex-col pt-5">
                @if ($item['title'])
                  <x-ui.title :tag="$title ? $contents['next_heading'] : $contents['title_tag']" class="text-xl font-semibold">
                    {{ $item['title'] }}
                  </x-ui.title>
                @endif

                @if ($item['text'])
                  <p class="mt-2">{!! nl2br(e($item['text'])) !!}</p>
                @endif

                @if ($item['link'])
                  <div class="mt-auto pt-5">
                    <x-ui.button :link="$item['link']['url']" :target="$item['link']['target']" :label="$item['link']['label']" type="secondary">
                      {{ $item['link']['label'] }}
                    </x-ui.button>
                  </div>
                @endif
              </div>
            @endif
          </div>
        @endforeach
      </div>

      @if (count($slides) > 1)
        <div class="swiper-pagination"></div>
      @endif
    </div>
  @endif
</x-block.section>
