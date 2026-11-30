{{--
  Modulo: Call to action

  Markup del blocco Call to action. I dati sono preparati in blocks/cta.

  Titolo e testo a sinistra, pulsante a destra da md; su mobile il pulsante va
  sotto il testo. Sfondo e colore del testo arrivano dalle Impostazioni blocco.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var string $text Testo (testo semplice, gli a capo diventano <br>).
  @var array{url: string, target: string, label: string}|null $cta Pulsante (null se l'URL non è valido).
--}}

<x-block.section :section="$section">
  <div class="flex flex-col items-start gap-8 md:flex-row md:items-center md:justify-between">
    <div class="max-w-2xl">
      <x-ui.title :tag="$contents['title_tag']" class="text-3xl leading-tight font-bold text-balance md:text-4xl">
        {{ $title }}
      </x-ui.title>

      @if ($text)
        <p class="mt-4 text-lg">{!! nl2br(e($text)) !!}</p>
      @endif
    </div>

    @if ($cta)
      <x-ui.button :link="$cta['url']" :target="$cta['target']" :label="$cta['label']" class="shrink-0">
        {{ $cta['label'] }}
      </x-ui.button>
    @endif
  </div>
</x-block.section>
