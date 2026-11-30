{{--
  Modulo: Separatore

  Markup del blocco Separatore. I dati sono preparati in blocks/divider.

  Le spaziature sono solo quelle delle Impostazioni blocco (padding e margin
  della sezione). Varianti di $style:
  - linea (default): un <hr> nel colore del testo, attenuato;
  - spazio: nessun contenuto, solo le spaziature della sezione.

  @var array{id: string, class: string, style: string} $section Attributi della sezione di blocco.
  @var array{title_tag: string, next_heading: string} $contents Convenzione dei titoli del blocco (non usata: nessun titolo).
  @var 'linea'|'spazio'|'' $style Stile del separatore.
--}}

<x-block.section :section="$section">
  @if ($style !== 'spazio')
    <hr class="border-current opacity-20">
  @endif
</x-block.section>
