{{--
  Témoignages de l'accueil : de vrais avis saisis dans Admin › Témoignages, avec leur provenance
  (site, TikTok, Facebook, Instagram, WhatsApp) et le lien vers la publication d'origine.
  La rubrique n'apparaît que s'il y a au moins un témoignage visible.
--}}
@if ($testimonials->isNotEmpty())
  <section class="lia-avis" aria-labelledby="lia-avis-title">
    <div class="container">
      <p class="lia-avis__kicker">Elles en parlent</p>
      <h2 class="lia-avis__title" id="lia-avis-title">Nos clientes témoignent</h2>

      <div class="lia-avis__row" tabindex="0" aria-label="Témoignages, faites défiler">
        @foreach ($testimonials as $testimonial)
          @php
            $source = $testimonial->source ?? \App\Enums\TestimonialSource::Site;
            $href = $testimonial->sourceHref();
          @endphp
          <article class="lia-avis__card">
            <span class="lia-avis__badge" style="--badge: {{ $source->color() }};">
              <i aria-hidden="true"></i>{{ $source->badge() }}
            </span>

            @if ($testimonial->imageUrl())
              <img class="lia-avis__capture" src="{{ $testimonial->imageUrl() }}" alt="Capture de la publication de {{ $testimonial->author_name }}" loading="lazy">
            @endif

            <blockquote class="lia-avis__quote">{{ $testimonial->content }}</blockquote>

            <footer class="lia-avis__author">
              @if ($testimonial->avatarUrl())
                <img class="lia-avis__avatar" src="{{ $testimonial->avatarUrl() }}" alt="" loading="lazy">
              @else
                <span class="lia-avis__avatar lia-avis__avatar--initials" aria-hidden="true">{{ $testimonial->initials() }}</span>
              @endif
              <span class="lia-avis__who">
                <strong>{{ $testimonial->author_name }}</strong>
                @if ($testimonial->author_role)
                  <small>{{ $testimonial->author_role }}</small>
                @endif
              </span>
              @if ($href)
                <a class="lia-avis__link" href="{{ $href }}" target="_blank" rel="noopener nofollow">Voir la publication</a>
              @endif
            </footer>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  <style>
    .lia-avis { padding: 72px 0 80px; background: #0d0b09; color: #f7f0e4; }
    .lia-avis__kicker { margin: 0 0 10px; text-align: center; color: #C5A059; font-size: 13px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; }
    .lia-avis__title { margin: 0 0 40px; text-align: center; color: #f7f0e4; font-size: clamp(28px, 4vw, 42px); }
    .lia-avis__row { display: flex; gap: 22px; overflow-x: auto; scroll-snap-type: x mandatory; padding: 4px 4px 18px; scrollbar-width: thin; scrollbar-color: #C5A059 transparent; }
    .lia-avis__card { flex: 0 0 min(360px, 86vw); scroll-snap-align: start; display: flex; flex-direction: column; gap: 16px; padding: 24px;
      background: #17140f; border: 1px solid rgba(197, 160, 89, .28); border-radius: 18px; }
    .lia-avis__badge { align-self: flex-start; display: inline-flex; align-items: center; gap: 8px; padding: 5px 12px 5px 8px; border-radius: 999px;
      background: rgba(247, 240, 228, .08); color: #f7f0e4; font-size: 12px; font-weight: 600; letter-spacing: .04em; }
    .lia-avis__badge i { width: 10px; height: 10px; border-radius: 50%; background: var(--badge); box-shadow: 0 0 0 2px rgba(247, 240, 228, .25); }
    .lia-avis__capture { width: 100%; max-height: 220px; object-fit: cover; border-radius: 12px; }
    .lia-avis__quote { flex: 1; margin: 0; padding: 0; border: 0; color: #f7f0e4; font-size: 16px; line-height: 1.6; }
    .lia-avis__quote::before { content: '“'; display: block; height: 22px; color: #C5A059; font-size: 44px; line-height: 1; font-family: Georgia, serif; }
    .lia-avis__author { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .lia-avis__avatar { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; flex: none; }
    .lia-avis__avatar--initials { display: grid; place-items: center; background: #C5A059; color: #0d0b09; font-weight: 700; font-size: 15px; }
    .lia-avis__who { display: flex; flex-direction: column; min-width: 0; flex: 1; }
    .lia-avis__who strong { color: #f7f0e4; font-weight: 600; }
    .lia-avis__who small { color: rgba(247, 240, 228, .7); font-size: 13px; }
    .lia-avis__link { color: #C5A059; font-size: 13px; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .lia-avis__link:hover, .lia-avis__link:focus-visible { color: #f7f0e4 !important; }
    @media (min-width: 992px) {
      .lia-avis__row { justify-content: safe center; }
    }
  </style>
@endif
