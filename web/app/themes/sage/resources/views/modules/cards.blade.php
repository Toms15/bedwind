{{--
  Modulo: Card

  Markup del blocco Card. I dati sono preparati in blocks/cards.

  Griglia di card: una colonna su mobile, due da sm, tre da lg. Il titolo di
  ogni card è un livello sotto il titolo del blocco (next_heading), oppure
  prende title_tag se il blocco non ha un titolo, così i livelli non saltano.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var string $intro Introduzione (testo semplice, gli a capo diventano <br>).
  @var list<array{title: string, text: string, image: int, link: array{url: string, target: string, label: string}|null}> $cards Card (le righe vuote sono scartate).
--}}

<x-block.section :section="$section">
  @if ($title || $intro)
    <div class="mb-10 max-w-3xl">
      @if ($title)
        <x-ui.title :tag="$contents['title_tag']" class="text-3xl leading-tight font-bold text-balance md:text-4xl">
          {{ $title }}
        </x-ui.title>
      @endif

      @if ($intro)
        <p @class(['text-lg', 'mt-4' => $title])>{!! nl2br(e($intro)) !!}</p>
      @endif
    </div>
  @endif

  @if ($cards)
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      @foreach ($cards as $item)
        <li class="flex flex-col overflow-hidden rounded-lg border border-black/10">
          @if ($item['image'])
            <x-ui.image :id="$item['image']" size="medium_large"
              sizes="(min-width: 64rem) 33vw, (min-width: 40rem) 50vw, 100vw"
              class="aspect-3/2 h-auto w-full object-cover" />
          @endif

          <div class="flex flex-1 flex-col p-6">
            <x-ui.title :tag="$title ? $contents['next_heading'] : $contents['title_tag']" class="text-xl font-semibold">
              {{ $item['title'] }}
            </x-ui.title>

            @if ($item['text'])
              <p class="mt-3">{!! nl2br(e($item['text'])) !!}</p>
            @endif

            @if ($item['link'])
              <div class="mt-auto pt-6">
                <x-ui.button :link="$item['link']['url']" :target="$item['link']['target']" :label="$item['link']['label']" type="secondary">
                  {{ $item['link']['label'] }}
                </x-ui.button>
              </div>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</x-block.section>
