{{-- $footerLogo, $logoAlt e $logoSizes (composer App): $footerLogo è una variabile lazy, sempre truthy, va chiamata per ottenere il valore; sizes sull'altezza massima di 64px (max-h-16). loading="eager" anche se è sotto la piega: con lazy il core antepone "auto," a sizes e, con w-auto, il browser allargherebbe alla cella un logo più stretto e più basso di 64px; fetchpriority="auto" come nell'header, così il core non gli dà "high". --}}
@php($logo = $footerLogo())

<footer
  class="content-info w-full overflow-x-clip bg-black text-white {{ \App\Blocks\BlockSection::PADDING['py']['l'] }}">
  <div class="container mx-auto px-6 3xl:px-0">
    <div class="grid grid-cols-12 gap-6">
      <div class="col-span-12 md:col-span-6 lg:col-span-3">
        @if ($logo)
          <x-ui.image :id="$logo" size="medium" :sizes="$logoSizes($logo, 64)" :alt="$logoAlt($logo)" :fallback="false"
            loading="eager"
            fetchpriority="auto" class="h-auto max-h-16 w-auto" />
        @else
          <p>{{ $siteName }}</p>
        @endif
      </div>
    </div>
  </div>
</footer>
