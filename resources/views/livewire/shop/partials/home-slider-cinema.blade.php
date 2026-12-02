{{--
  Bannière d'accueil, modèle « Cinéma » : pleine largeur, les bannières se poussent l'une l'autre
  en continu (glissement latéral, flou de mouvement, plans à des vitesses différentes, une
  ambiance par bannière). Mêmes données que le modèle classique : $homeSlides (HomeSlide).
  Activé dans Admin › Paramètres › Boutique › Page d'accueil › Modèle de bannière.
--}}
@php
  // Une ambiance par bannière, dans l'ordre (noir, olive, vert, brun, anthracite).
  $cinemaTints = ['13, 11, 9', '24, 26, 12', '10, 26, 18', '36, 20, 12', '20, 20, 24'];
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">

<section class="lia-cine" data-lia-cine wire:ignore aria-roledescription="carousel" aria-label="Bannières">
  <svg class="lia-cine__defs" width="0" height="0" aria-hidden="true" focusable="false">
    <filter id="lia-cine-blur" x="-10%" y="0" width="120%" height="100%">
      <feGaussianBlur in="SourceGraphic" stdDeviation="0 0" />
    </filter>
  </svg>

  <div class="lia-cine__stage">
    @foreach ($homeSlides as $index => $slide)
      @php
        $isVideo = $slide->isVideo();
        $mediaUrl = $slide->mediaUrl();
        $buttonHref = $slide->buttonHref();
        $tint = $cinemaTints[$index % count($cinemaTints)];
      @endphp
      <article
        class="lia-cine__slide{{ $index === 0 ? ' is-active' : '' }}"
        style="--tint: {{ $tint }};"
        data-lia-cine-slide
        aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
      >
        <div class="lia-cine__media" data-depth="0">
          @if ($isVideo && $mediaUrl)
            <video muted loop playsinline preload="metadata" @if ($slide->posterUrl()) poster="{{ $slide->posterUrl() }}" @endif>
              <source src="{{ $mediaUrl }}" type="{{ $slide->videoMimeType() }}">
            </video>
          @elseif ($mediaUrl)
            <img src="{{ $mediaUrl }}" alt="" @if ($index > 0) loading="lazy" @endif>
          @endif
        </div>
        <div class="lia-cine__veil"></div>
        <div class="lia-cine__sparkles" data-depth="0.9" aria-hidden="true">
          @for ($i = 0; $i < 12; $i++)
            <span style="--x: {{ ($i * 37 + $index * 11) % 100 }}%; --y: {{ ($i * 53 + 7) % 90 }}%; --s: {{ 6 + ($i * 5) % 12 }}px; --d: {{ 7 + ($i * 3) % 8 }}s;"></span>
          @endfor
        </div>
        <div class="lia-cine__content">
          @if ($slide->kicker)
            <p class="lia-cine__kicker" data-depth="0.2">{{ $slide->kicker }}</p>
          @endif
          @if ($slide->title)
            <h2 class="lia-cine__title" data-depth="0.4">{{ $slide->title }}</h2>
          @endif
          @if ($buttonHref)
            <a class="lia-cine__button" data-depth="0.65" href="{{ $buttonHref }}">{{ $slide->button_label }}</a>
          @endif
        </div>
      </article>
    @endforeach
  </div>

  @if ($homeSlides->count() > 1)
    <button type="button" class="lia-cine__arrow lia-cine__arrow--prev" data-lia-cine-prev aria-label="Bannière précédente"><span aria-hidden="true">&#8249;</span></button>
    <button type="button" class="lia-cine__arrow lia-cine__arrow--next" data-lia-cine-next aria-label="Bannière suivante"><span aria-hidden="true">&#8250;</span></button>
    <div class="lia-cine__bars" aria-hidden="true">
      @foreach ($homeSlides as $index => $slide)
        <button type="button" tabindex="-1" data-lia-cine-bar="{{ $index }}"><span></span></button>
      @endforeach
    </div>
  @endif
</section>

<style>
  .lia-cine { position: relative; width: 100%; height: min(86vh, 780px); min-height: 460px; overflow: hidden; background: #0d0b09; color: #f7f0e4; isolation: isolate; }
  .lia-cine__defs { position: absolute; }
  .lia-cine__stage { position: absolute; inset: 0; }
  .lia-cine__slide { position: absolute; inset: 0; overflow: hidden; visibility: hidden; will-change: transform; }
  .lia-cine__slide.is-active, .lia-cine__slide.is-moving { visibility: visible; }
  .lia-cine__media { position: absolute; inset: 0; will-change: transform; }
  .lia-cine__media img, .lia-cine__media video { width: 100%; height: 100%; object-fit: cover; object-position: 70% 20%; display: block; }
  .lia-cine__slide.is-active .lia-cine__media img { animation: lia-cine-zoom 9s ease-out forwards; }
  .lia-cine__veil { position: absolute; inset: 0; background:
      linear-gradient(90deg, rgba(var(--tint), .94) 0%, rgba(var(--tint), .78) 34%, rgba(var(--tint), .18) 68%, rgba(var(--tint), 0) 100%),
      linear-gradient(0deg, rgba(var(--tint), .55) 0%, rgba(var(--tint), 0) 40%); }
  .lia-cine__content { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; gap: 18px;
    padding: 0 clamp(24px, 8vw, 140px); max-width: 1400px; }
  .lia-cine__content > * { will-change: transform; }
  .lia-cine__kicker { margin: 0; padding: 8px 20px; border: 2px solid #d4a853; border-radius: 999px; color: #d4a853; font-size: clamp(12px, 1.1vw, 15px);
    font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
  .lia-cine__title { margin: 0; max-width: min(9em, 44vw); font-family: 'Anton', 'Oswald', 'Impact', sans-serif; font-weight: 400; font-size: clamp(40px, 6vw, 104px);
    line-height: .98; letter-spacing: .01em; text-transform: uppercase; color: #f7f0e4; }
  .lia-cine__button { display: inline-flex; align-items: center; margin-top: 10px; padding: 16px 34px; border-radius: 999px; background: #d4a853; color: #0d0b09;
    font-weight: 700; letter-spacing: .06em; text-transform: uppercase; text-decoration: none; transition: background .2s ease; }
  .lia-cine__button:hover, .lia-cine__button:focus-visible { background: #f7f0e4; color: #0d0b09; }
  .lia-cine__sparkles { position: absolute; inset: 0; pointer-events: none; will-change: transform; }
  .lia-cine__sparkles span { position: absolute; left: var(--x); top: var(--y); width: var(--s); height: var(--s); border-radius: 50%;
    background: radial-gradient(circle, rgba(236, 200, 120, .9) 0%, rgba(236, 200, 120, 0) 70%); animation: lia-cine-float var(--d) ease-in-out infinite alternate; }
  .lia-cine__arrow { position: absolute; top: 50%; z-index: 3; width: 48px; height: 48px; margin-top: -24px; border: 0; border-radius: 50%;
    background: rgba(247, 240, 228, .92); color: #0d0b09; display: grid; place-items: center; cursor: pointer; font-size: 30px; line-height: 1; padding: 0 0 4px; transition: background .2s ease; }
  .lia-cine__arrow:hover, .lia-cine__arrow:focus-visible { background: #d4a853; }
  .lia-cine__arrow--prev { left: clamp(10px, 2vw, 28px); }
  .lia-cine__arrow--next { right: clamp(10px, 2vw, 28px); }
  .lia-cine__bars { position: absolute; left: clamp(24px, 8vw, 140px); right: clamp(24px, 8vw, 140px); bottom: 28px; z-index: 3; display: flex; gap: 10px; max-width: 520px; }
  .lia-cine__bars button { flex: 1; height: 18px; padding: 7px 0; border: 0; background: none; cursor: pointer; }
  .lia-cine__bars button::before { content: ''; display: block; height: 4px; border-radius: 2px; background: rgba(255, 255, 255, .32); }
  .lia-cine__bars span { display: block; height: 4px; margin-top: -4px; border-radius: 2px; background: #d4a853; width: 0; }
  .lia-cine__bars .is-done span { width: 100%; }
  @keyframes lia-cine-zoom { from { transform: scale(1.04); } to { transform: scale(1.12); } }
  @keyframes lia-cine-float { from { transform: translate3d(0, 14px, 0); opacity: .35; } to { transform: translate3d(10px, -26px, 0); opacity: .95; } }
  @media (max-width: 767px) {
    .lia-cine { height: min(78vh, 620px); }
    .lia-cine__content { justify-content: flex-end; padding-bottom: 84px; }
    .lia-cine__title { max-width: 100%; font-size: clamp(38px, 11vw, 64px); }
    .lia-cine__veil { background: linear-gradient(0deg, rgba(var(--tint), .96) 0%, rgba(var(--tint), .8) 38%, rgba(var(--tint), 0) 74%); }
    .lia-cine__arrow { display: none; }
  }
  @media (prefers-reduced-motion: reduce) {
    .lia-cine__slide.is-active .lia-cine__media img, .lia-cine__sparkles span { animation: none; }
  }
</style>

<script>
  (function () {
    function start(root) {
      if (root.dataset.liaCineReady) { return; }
      root.dataset.liaCineReady = '1';

      var slides = [].slice.call(root.querySelectorAll('[data-lia-cine-slide]'));
      var bars = [].slice.call(root.querySelectorAll('[data-lia-cine-bar]'));
      var stage = root.querySelector('.lia-cine__stage');
      var blur = root.querySelector('#lia-cine-blur feGaussianBlur');
      var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var HOLD = 6000, MOVE = reduce ? 1 : 750;
      var current = 0, moving = false, holdStart = performance.now(), paused = false, pausedAt = 0;

      function ease(t) { return t * t * t * (t * (6 * t - 15) + 10); }
      function speed(t) { return 30 * t * t * (1 - t) * (1 - t); }

      // Place une bannière à « offset » largeurs d'écran ; chaque plan ajoute son propre décalage.
      function place(slide, offset) {
        slide.style.transform = 'translate3d(' + (offset * 100) + '%, 0, 0)';
        var layers = slide.querySelectorAll('[data-depth]');
        for (var i = 0; i < layers.length; i++) {
          var depth = parseFloat(layers[i].dataset.depth);
          layers[i].style.transform = depth ? 'translate3d(' + (offset * depth * 100) + 'vw, 0, 0)' : '';
        }
      }

      function play(slide, on) {
        var video = slide.querySelector('video');
        if (!video) { return; }
        if (on) { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } } else { video.pause(); }
      }

      function go(target, direction) {
        if (moving || slides.length < 2) { return; }
        target = (target + slides.length) % slides.length;
        if (target === current) { return; }
        var from = slides[current], to = slides[target], t0 = performance.now();
        moving = true;
        to.classList.add('is-moving');
        play(to, true);

        (function frame(now) {
          var t = Math.min(1, (now - t0) / MOVE), p = ease(t);
          place(from, -direction * p);
          place(to, direction * (1 - p));
          if (blur && !reduce) {
            var px = Math.min(22, speed(t) * stage.clientWidth / 900);
            blur.setAttribute('stdDeviation', px.toFixed(1) + ' 0');
            stage.style.filter = px > 0.6 ? 'url(#lia-cine-blur)' : '';
          }
          if (t < 1) { requestAnimationFrame(frame); return; }
          stage.style.filter = '';
          from.classList.remove('is-active');
          from.setAttribute('aria-hidden', 'true');
          play(from, false);
          to.classList.remove('is-moving');
          to.classList.add('is-active');
          to.setAttribute('aria-hidden', 'false');
          place(from, 0);
          place(to, 0);
          current = target;
          moving = false;
          holdStart = performance.now();
        })(t0);
      }

      function tick(now) {
        if (!root.isConnected) { return; }
        if (!moving && !paused && slides.length > 1) {
          var elapsed = now - holdStart;
          for (var i = 0; i < bars.length; i++) {
            bars[i].classList.toggle('is-done', i < current);
            bars[i].firstElementChild.style.width = i === current ? Math.min(100, elapsed / HOLD * 100) + '%' : '';
          }
          if (elapsed >= HOLD) { go(current + 1, 1); }
        }
        requestAnimationFrame(tick);
      }

      function pause(on) {
        if (on && !paused) { paused = true; pausedAt = performance.now(); }
        if (!on && paused) { paused = false; holdStart += performance.now() - pausedAt; }
      }

      var prev = root.querySelector('[data-lia-cine-prev]'), next = root.querySelector('[data-lia-cine-next]');
      if (prev) { prev.addEventListener('click', function () { go(current - 1, -1); }); }
      if (next) { next.addEventListener('click', function () { go(current + 1, 1); }); }
      bars.forEach(function (bar, i) { bar.addEventListener('click', function () { go(i, i > current ? 1 : -1); }); });
      root.addEventListener('mouseenter', function () { pause(true); });
      root.addEventListener('mouseleave', function () { pause(false); });
      document.addEventListener('visibilitychange', function () { pause(document.hidden); });

      var touchX = null;
      root.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
      root.addEventListener('touchend', function (e) {
        if (touchX === null) { return; }
        var dx = e.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) > 45) { go(current + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); }
      }, { passive: true });

      play(slides[0], true);
      requestAnimationFrame(tick);
    }

    function boot() { [].forEach.call(document.querySelectorAll('[data-lia-cine]'), start); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
    document.addEventListener('livewire:navigated', boot);
  })();
</script>
