{{--
  Modulo: Galleria

  Markup del blocco Galleria. I dati sono preparati in blocks/gallery.

  Griglia di immagini quadrate (object-cover): due colonne su mobile, tre da md,
  quattro da lg. Il testo alternativo arriva dall'allegato.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco.
  @var string $title Titolo del blocco.
  @var list<int> $images ID delle immagini (vuoto se non ce ne sono).
--}}

<x-block.section :section="$section">
  @if ($title)
    <x-ui.title :tag="$contents['title_tag']" class="mb-8 text-3xl leading-tight font-bold text-balance md:text-4xl">
      {{ $title }}
    </x-ui.title>
  @endif

  @if ($images)
    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
      @foreach ($images as $image_id)
        <li>
          <x-ui.image :id="$image_id" size="medium_large" sizes="(min-width: 64rem) 25vw, (min-width: 48rem) 33vw, 50vw"
            class="aspect-square h-auto w-full rounded-lg object-cover" />
        </li>
      @endforeach
    </ul>
  @endif
</x-block.section>
