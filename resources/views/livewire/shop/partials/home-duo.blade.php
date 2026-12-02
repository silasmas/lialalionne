{{--
  Les deux encarts sous la bannière (Nouveautés, Offres spéciales) : photo du produit à gauche,
  texte à droite sur un fond uni, pour que le texte ne passe plus sur la photo.
--}}
<section class="lia-duo">
  <div class="container">
    <div class="lia-duo__grid">
      <a class="lia-duo__card" href="{{ route('shop.catalog', ['selection' => 'nouveautes']) }}">
        <span class="lia-duo__media">
          <img src="{{ $newArrivalBanner?->primaryImageUrl() ?? $sw('images/shop_banner_img1.jpg') }}" alt="{{ $newArrivalBanner?->name ?? 'Nouveautés Lialalionne' }}" loading="lazy">
        </span>
        <span class="lia-duo__text">
          <span class="lia-duo__kicker">Nouveautés</span>
          <span class="lia-duo__title">{{ $newArrivalBanner?->name ?? 'Nouvelle collection' }}</span>
          <span class="lia-duo__cta">Voir les nouveautés</span>
        </span>
      </a>
      <a class="lia-duo__card lia-duo__card--dark" href="{{ route('shop.catalog', ['selection' => 'offres']) }}">
        <span class="lia-duo__media">
          <img src="{{ $specialOfferBanner?->primaryImageUrl() ?? $sw('images/shop_banner_img2.jpg') }}" alt="{{ $specialOfferBanner?->name ?? 'Offres spéciales Lialalionne' }}" loading="lazy">
        </span>
        <span class="lia-duo__text">
          <span class="lia-duo__kicker">Offres spéciales</span>
          <span class="lia-duo__title">
            @if ($specialOfferDiscountPercent > 0)
              Jusqu'à {{ $specialOfferDiscountPercent }}% de rabais
            @else
              {{ $specialOfferBanner?->name ?? 'Soins visage & corps' }}
            @endif
          </span>
          <span class="lia-duo__cta">Voir les offres</span>
        </span>
      </a>
    </div>
  </div>
</section>

<style>
  .lia-duo { padding: 56px 0 20px; }
  .lia-duo__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px; }
  .lia-duo__card { display: grid; grid-template-columns: 44% 1fr; min-height: 240px; border-radius: 18px; overflow: hidden; background: #f7f0e4; color: #0d0b09 !important;
    text-decoration: none; border: 1px solid rgba(197, 160, 89, .35); transition: box-shadow .2s ease, border-color .2s ease; }
  .lia-duo__card:hover, .lia-duo__card:focus-visible { box-shadow: 0 14px 34px rgba(13, 11, 9, .16); border-color: #C5A059; }
  .lia-duo__card--dark { background: #0d0b09; color: #f7f0e4 !important; }
  .lia-duo__media { display: block; background: #ecebea; min-width: 0; }
  .lia-duo__media img { width: 100%; height: 100%; min-height: 240px; object-fit: cover; display: block; }
  .lia-duo__text { display: flex; flex-direction: column; justify-content: center; gap: 10px; padding: 24px 26px; min-width: 0; }
  .lia-duo__kicker { color: #9a7634; font-size: 13px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
  .lia-duo__card--dark .lia-duo__kicker { color: #C5A059; }
  .lia-duo__title { font-size: clamp(20px, 2.1vw, 28px); font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; }
  .lia-duo__cta { align-self: flex-start; margin-top: 6px; padding-bottom: 3px; border-bottom: 2px solid #C5A059; font-weight: 600; font-size: 14px; }
  @media (max-width: 767px) {
    .lia-duo { padding-top: 36px; }
    .lia-duo__grid { grid-template-columns: 1fr; gap: 18px; }
    .lia-duo__card { grid-template-columns: 40% 1fr; min-height: 180px; }
    .lia-duo__media img { min-height: 180px; }
  }
</style>
