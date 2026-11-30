{{--
  Modulo: Only text

  Markup del blocco Only text. I dati sono preparati in blocks/only-text.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array $contents Contenuti del blocco (title, title_tag, next_heading, content).
  @var list<array{url: string, target: string, label: string}> $buttons Pulsanti validi.
--}}

<x-block.section :section="$section">
  @if ($contents['title'])
    <x-ui.title :tag="$contents['title_tag']" class="mb-6">{{ $contents['title'] }}</x-ui.title>
  @endif

  @if ($contents['content'])
    <div>
      {!! $contents['content'] !!}
    </div>
  @endif

  @if ($buttons)
    <div class="mt-8 flex flex-wrap gap-4">
      @foreach ($buttons as $button)
        <x-ui.button :link="$button['url']" :target="$button['target']" :label="$button['label']">
          {{ $button['label'] }}
        </x-ui.button>
      @endforeach
    </div>
  @endif
</x-block.section>
