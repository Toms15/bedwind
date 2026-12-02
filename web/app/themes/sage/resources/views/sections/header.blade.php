{{-- $headerLogo, $logoAlt, $logoSizes e $isFrontPage (composer App): le variabili lazy sono sempre truthy, vanno chiamate per ottenere il valore. Il logo è sopra la piega: loading="eager", ma senza la prop eager e con fetchpriority="auto", perché altrimenti il core darebbe "high" a un logo di almeno 50000 px² (es. quadrato) togliendo priorità all'immagine LCP; sizes sull'altezza massima di 80px (max-h-20). --}}
@php($logo = $headerLogo())

<header class="banner">
  <a class="brand no-underline" href="{{ home_url('/') }}" rel="home"
    @if ($isFrontPage()) aria-current="page" @endif>
    @if ($logo)
      <x-ui.image :id="$logo" size="medium" :sizes="$logoSizes($logo, 80)" :alt="$logoAlt($logo)" :fallback="false" loading="eager"
        fetchpriority="auto"
        class="h-auto max-h-20 w-auto" />
    @else
      {{ $siteName }}
    @endif
  </a>

  @if (has_nav_menu('primary_navigation'))
    <nav class="nav-primary [&_a]:no-underline" aria-label="{{ __('Menu principale', 'sage') }}">
      {!! wp_nav_menu(['theme_location' => 'primary_navigation', 'menu_class' => 'nav', 'echo' => false]) !!}
    </nav>
  @endif
</header>
