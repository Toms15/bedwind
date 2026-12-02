{{-- $footerLogo, $logoAlt e $logoSizes (composer App): $footerLogo è una variabile lazy, sempre truthy, va chiamata per ottenere il valore; sizes sull'altezza massima di 64px (max-h-16). loading="eager" anche se è sotto la piega: con lazy il core antepone "auto," a sizes e, con w-auto, il browser allargherebbe alla cella un logo più stretto e più basso di 64px; fetchpriority="auto" come nell'header, così il core non gli dà "high"; self-start perché la cella flex non lo stiri. --}}
@php($logo = $footerLogo())

<footer
  class="content-info w-full overflow-x-clip bg-black text-white {{ \App\Blocks\BlockSection::PADDING['py']['l'] }}">
  <div class="container mx-auto px-6 3xl:px-0">
    <div class="grid grid-cols-12 gap-6">
      <div class="col-span-12 flex flex-col gap-6 md:col-span-6 lg:col-span-3">
        @if ($logo)
          <x-ui.image :id="$logo" size="medium" :sizes="$logoSizes($logo, 64)" :alt="$logoAlt($logo)" :fallback="false"
            loading="eager"
            fetchpriority="auto" class="h-auto max-h-16 w-auto self-start" />
        @else
          <p>{{ $siteName }}</p>
        @endif
        @php(dynamic_sidebar('sidebar-footer-1'))
      </div>
      <div class="col-span-12 flex flex-col gap-6 md:col-span-6 lg:col-span-3">
        @php(dynamic_sidebar('sidebar-footer-2'))
      </div>
      <div class="col-span-12 flex flex-col gap-6 md:col-span-6 lg:col-span-3">
        @php(dynamic_sidebar('sidebar-footer-3'))
      </div>
      <div class="col-span-12 flex flex-col gap-6 md:col-span-6 lg:col-span-3">
        @php(dynamic_sidebar('sidebar-footer-4'))
      </div>
    </div>
  </div>
</footer>
