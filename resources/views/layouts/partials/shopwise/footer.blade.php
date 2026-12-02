<footer class="footer_dark">
  <div class="footer_top">
    <div class="container">
      <div class="row">
        <div class="col-lg-3 col-md-6 col-sm-12">
          <div class="widget">
            <div class="footer_logo">
              <a href="{{ route('home') }}"><img src="{{ asset('assets/logo.jpeg') }}" alt="Lialalionne"></a>
            </div>
            <p>Soins corporels premium pour prendre soin de votre peau, naturellement.</p>
          </div>
          <div class="widget">
            @php
              try {
                $socialLinks = app(\App\Services\SiteSettingsService::class)->socialLinks();
              } catch (\Throwable) {
                $socialLinks = [];
              }
            @endphp
            @if ($socialLinks !== [])
              <ul class="social_icons social_white lia-social">
                @foreach ($socialLinks as $link)
                  <li>
                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}">
                      @if ($link['icon'])
                        <i class="{{ $link['icon'] }}" aria-hidden="true"></i>
                      @else
                        <span class="lia-social__text" aria-hidden="true">{{ $link['text'] }}</span>
                      @endif
                    </a>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
        <div class="col-lg-2 col-md-3 col-sm-6">
          <div class="widget">
            <h6 class="widget_title">Liens utiles</h6>
            <ul class="widget_links">
              <li><a href="{{ route('shop.about') }}">À propos</a></li>
              <li><a href="{{ route('shop.catalog') }}">Boutique</a></li>
              <li><a href="{{ route('shop.compare') }}">Comparer</a></li>
              <li><a href="{{ route('legal.show', 'cgv') }}">Conditions Générales de Vente</a></li>
              <li><a href="{{ route('legal.show', 'confidentialite') }}">Politique de confidentialité</a></li>
              <li><a href="{{ route('legal.show', 'retours') }}">Retours</a></li>
              <li><a href="#" data-open-cookie-consent>Gérer les cookies</a></li>
            </ul>
          </div>
        </div>
        <div class="col-lg-2 col-md-3 col-sm-6">
          <div class="widget">
            <h6 class="widget_title">Catégories</h6>
            <ul class="widget_links">
              @forelse ($footerCategories as $category)
                <li><a href="{{ route('shop.catalog', ['categorie' => $category->id]) }}">{{ $category->name }}</a></li>
              @empty
                <li><a href="{{ route('shop.catalog') }}">Tous les produits</a></li>
              @endforelse
            </ul>
          </div>
        </div>
        <div class="col-lg-2 col-md-6 col-sm-6">
          <div class="widget">
            <h6 class="widget_title">Mon compte</h6>
            <ul class="widget_links">
              @auth
                <li><a href="{{ route('account.dashboard') }}">Mon compte</a></li>
                <li><a href="{{ route('account.orders') }}">Mes commandes</a></li>
                <li><a href="{{ route('account.favorites') }}">Mes favoris</a></li>
              @else
                <li><a href="{{ route('account.login') }}">Connexion</a></li>
                <li><a href="{{ route('account.register') }}">Inscription</a></li>
              @endauth
              <li><a href="{{ route('shop.cart') }}">Panier</a></li>
              <li><a href="{{ route('shop.checkout') }}">Commander</a></li>
            </ul>
          </div>
        </div>
        <div class="col-lg-3 col-md-4 col-sm-6">
          <div class="widget">
            <h6 class="widget_title">Contact</h6>
            <ul class="contact_info contact_info_light">
              <li>
                <i class="ti-location-pin"></i>
                <p>Kinshasa, République Démocratique du Congo</p>
              </li>
              <li>
                <i class="ti-email"></i>
                <a href="mailto:contact@lialalionne.com">contact@lialalionne.com</a>
              </li>
              <li>
                <i class="ti-mobile"></i>
                <p>+243 000 000 000</p>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="bottom_footer border-top-tran">
    <div class="container">
      <div class="row">
        <div class="col-md-6">
          <p class="mb-md-0 text-center text-md-start">&copy; {{ date('Y') }} Lialalionne. Tous droits réservés.</p>
        </div>
        <div class="col-md-6">
          <ul class="footer_payment lia-pay text-center text-lg-end">
            <li><img src="{{ $sw('images/visa.png') }}" alt="Visa"></li>
            <li><img src="{{ $sw('images/master_card.png') }}" alt="Mastercard"></li>
            @foreach (\App\Enums\MobileMoneyOperator::all() as $operator)
              <li><span class="lia-pay__chip">{{ $operator->label() }}</span></li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>
  </div>
</footer>

<a href="#" class="scrollup" style="display: none;"><i class="ion-ios-arrow-up"></i></a>

<style>
  .lia-social__text { font-weight: 700; font-size: 15px; line-height: 1; }
  .lia-pay { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px; margin: 0; padding: 0; }
  .lia-pay li { margin: 0; padding: 0; list-style: none; }
  .lia-pay__chip { display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 5px; background: #f7f0e4; color: #0d0b09;
    font-size: 12px; font-weight: 700; letter-spacing: .02em; white-space: nowrap; }
  @media (min-width: 992px) { .lia-pay { justify-content: flex-end; } }
</style>
