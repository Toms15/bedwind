{{--
  Componente pulsanti precedente/successivo di un carosello Swiper.

  Props:
  - id (string)    Prefisso delle classi dei pulsanti: <id>-prev e <id>-next, da
                   passare a Swiper (navigation.prevEl/nextEl).
  - tone (string)  'overlay' (default): sfondo nero semitrasparente sfocato, per i
                   pulsanti sopra un'immagine; 'solid': sfondo nero pieno, per i
                   pulsanti su uno sfondo chiaro della pagina (icona bianca su
                   black-950, contrasto ben oltre il 3:1 di WCAG 1.4.11).

  Swiper aggiunge swiper-button-disabled al pulsante alla fine delle slide
  (attenuato e non cliccabile) e swiper-button-lock quando le slide stanno
  tutte nella riga (nascosto dal CSS di navigation di Swiper).
  Gli attributi extra (class, ...) vengono uniti al contenitore.
--}}
{{-- blade-formatter-disable --}}
@props([
  'id',
  'tone' => 'overlay',
])

@php
  $background = $tone === 'solid' ? 'bg-black-950 hover:bg-black-700' : 'bg-black-950/30 backdrop-blur-md';
@endphp
{{-- blade-formatter-enable --}}

<div {{ $attributes->merge(['class' => 'flex items-center justify-start gap-2']) }}>
  <button
    type="button"
    class="{{ $id }}-prev w-10 h-10 flex items-center justify-center rounded-full {{ $background }} cursor-pointer [&.swiper-button-disabled]:pointer-events-none [&.swiper-button-disabled]:opacity-50"
    aria-label="{{ __('Slide precedente', 'sage') }}">
    <x-ui.icon name="arrow-left" class="w-5 h-auto fill-white" />
  </button>

  <button
    type="button"
    class="{{ $id }}-next w-10 h-10 flex items-center justify-center rounded-full {{ $background }} cursor-pointer [&.swiper-button-disabled]:pointer-events-none [&.swiper-button-disabled]:opacity-50"
    aria-label="{{ __('Slide successiva', 'sage') }}">
    <x-ui.icon name="arrow-right" class="w-5 h-auto fill-white" />
  </button>
</div>
