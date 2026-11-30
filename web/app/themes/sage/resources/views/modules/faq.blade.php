{{--
  Modulo: FAQ

  Markup del blocco FAQ. I dati sono preparati in blocks/faq.

  Ogni domanda è un <details>/<summary> nativo: si apre e si chiude da tastiera
  e senza JS. La domanda è un titolo dentro il <summary> (ammesso da HTML), un
  livello sotto il titolo del blocco (next_heading) o title_tag se il blocco
  non ha un titolo, così i livelli non saltano.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var list<array{question: string, answer: string}> $questions Domande (le righe vuote sono scartate).
--}}

<x-block.section :section="$section">
  <div class="mx-auto max-w-3xl">
    @if ($title)
      <x-ui.title :tag="$contents['title_tag']" class="mb-8 text-3xl leading-tight font-bold text-balance md:text-4xl">
        {{ $title }}
      </x-ui.title>
    @endif

    @if ($questions)
      <div class="divide-y divide-black/10 border-y border-black/10">
        @foreach ($questions as $item)
          <details class="group">
            <summary
              class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current [&::-webkit-details-marker]:hidden">
              <x-ui.title :tag="$title ? $contents['next_heading'] : $contents['title_tag']" class="text-lg font-semibold">
                {{ $item['question'] }}
              </x-ui.title>
              <x-ui.icon name="caret-down" weight="bold"
                class="size-5 shrink-0 group-open:rotate-180 motion-safe:transition-transform" />
            </summary>

            @if ($item['answer'])
              <div class="pb-6 space-y-4">
                {!! $item['answer'] !!}
              </div>
            @endif
          </details>
        @endforeach
      </div>
    @endif
  </div>
</x-block.section>
