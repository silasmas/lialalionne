@php
  $megaMenuBanners = [
    [
      'image' => $sw('images/menu_banner1.jpg').'?v=2',
      'discount' => '10% de rabais',
      'title' => 'Nouveautés',
      'url' => route('shop.catalog', ['tri' => 'newest']),
    ],
    [
      'image' => $sw('images/menu_banner2.jpg').'?v=2',
      'discount' => '15% de rabais',
      'title' => 'Soins visage',
      'url' => route('shop.catalog'),
    ],
    [
      'image' => $sw('images/menu_banner3.jpg').'?v=2',
      'discount' => '23% de rabais',
      'title' => 'Soins corps',
      'url' => route('shop.catalog'),
    ],
  ];

  $megaMenuColumns = $shopwiseCategories->take(4);

  if ($megaMenuColumns->isEmpty()) {
    $megaMenuColumns = collect([
      (object) [
        'id' => null,
        'name' => 'Boutique',
        'products' => collect(),
      ],
    ]);
  }
@endphp

<header class="header_wrap fixed-top header_with_topbar">
  <div class="top-header d-none d-md-block">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-md-6">
          <div class="d-flex align-items-center">
            <livewire:shop.currency-selector theme="shopwise" />
            <ul class="contact_detail text-center text-lg-start ms-3 mb-0">
              <li><i class="ti-mobile"></i><span>Kinshasa, RDC</span></li>
            </ul>
          </div>
        </div>
        <div class="col-md-6">
          <div class="text-center text-md-end">
            <ul class="header_list">
              <li><a href="{{ route('shop.compare') }}"><i class="ti-control-shuffle"></i><span>Comparer</span></a></li>
              @auth
                <li><a href="{{ route('account.dashboard') }}"><i class="ti-user"></i><span>Mon compte</span></a></li>
              @else
                <li><a href="{{ route('account.login') }}"><i class="ti-user"></i><span>Connexion</span></a></li>
              @endauth
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bottom_header dark_skin main_menu_uppercase">
    <div class="container">
      <nav class="navbar navbar-expand-lg">
        <a class="navbar-brand" href="{{ route('home') }}">
          <img class="logo_light" src="{{ asset('assets/logo.jpeg') }}" alt="Lialalionne">
          <img class="logo_dark" src="{{ asset('assets/logo.jpeg') }}" alt="Lialalionne">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-expanded="false" aria-controls="navbarSupportedContent" aria-label="Ouvrir le menu">
          <span class="ion-android-menu"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end lia-side" id="navbarSupportedContent">
          <div class="lia-side__head d-lg-none">
            <span class="lia-side__title">Menu</span>
            <button type="button" class="lia-side__close" data-lia-side-close aria-label="Fermer le menu">&times;</button>
          </div>
          <ul class="navbar-nav">
            <li>
              <a class="nav-link nav_item {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Accueil</a>
            </li>
            <li>
              <a class="nav-link nav_item {{ request()->routeIs('shop.about') ? 'active' : '' }}" href="{{ route('shop.about') }}">À propos</a>
            </li>
            <li class="dropdown dropdown-mega-menu">
              <a class="dropdown-toggle nav-link {{ request()->routeIs(['shop.catalog', 'products.show']) ? 'active' : '' }}" href="#" data-bs-toggle="dropdown">Produits</a>
              <div class="dropdown-menu">
                <ul class="mega-menu d-lg-flex">
                  @foreach ($megaMenuColumns as $category)
                    <li class="mega-menu-col col-lg-3">
                      <ul>
                        <li class="dropdown-header">{{ $category->name }}</li>
                        <li>
                          <a class="dropdown-item nav-link nav_item" href="{{ $category->id ? route('shop.catalog', ['categorie' => $category->id]) : route('shop.catalog') }}">
                            Voir tout
                          </a>
                        </li>
                        @forelse ($category->products ?? [] as $product)
                          <li>
                            <a class="dropdown-item nav-link nav_item" href="{{ route('products.show', $product) }}">
                              {{ $product->name }}
                            </a>
                          </li>
                        @empty
                          <li>
                            <a class="dropdown-item nav-link nav_item" href="{{ route('shop.catalog') }}">
                              Découvrir la boutique
                            </a>
                          </li>
                        @endforelse
                      </ul>
                    </li>
                  @endforeach
                </ul>
                <div class="d-lg-flex menu_banners row g-3 px-3">
                  @foreach ($megaMenuBanners as $banner)
                    <div class="col-sm-4">
                      <div class="header-banner">
                        <img src="{{ $banner['image'] }}" alt="{{ $banner['title'] }}">
                        <div class="banne_info">
                          <h6>{{ $banner['discount'] }}</h6>
                          <h4>{{ $banner['title'] }}</h4>
                          <a href="{{ $banner['url'] }}">Acheter</a>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </li>
            <li>
              <a class="nav-link nav_item {{ request()->routeIs('shop.catalog') ? 'active' : '' }}" href="{{ route('shop.catalog') }}">Boutique</a>
            </li>
            @auth
              <li class="dropdown">
                <a
                  class="dropdown-toggle nav-link {{ request()->routeIs('account.*') ? 'active' : '' }}"
                  href="#"
                  data-bs-toggle="dropdown"
                >
                  Mon compte
                </a>
                <div class="dropdown-menu">
                  <ul>
                    <li>
                      <a class="dropdown-item nav-link nav_item" href="{{ route('account.dashboard') }}">Espace client</a>
                    </li>
                    <li>
                      <a class="dropdown-item nav-link nav_item" href="{{ route('account.orders') }}">Mes commandes</a>
                    </li>
                    <li>
                      <a class="dropdown-item nav-link nav_item" href="{{ route('account.favorites') }}">Mes favoris</a>
                    </li>
                    <li>
                      <form method="POST" action="{{ route('account.logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item nav-link nav_item border-0 bg-transparent w-100 text-start">
                          Déconnexion
                        </button>
                      </form>
                    </li>
                  </ul>
                </div>
              </li>
            @else
              <li>
                <a class="nav-link nav_item {{ request()->routeIs('account.login') ? 'active' : '' }}" href="{{ route('account.login') }}">Connexion</a>
              </li>
            @endauth
          </ul>
          <div class="lia-side__extra d-lg-none">
            <div class="lia-side__row">
              <span class="lia-side__label">Devise</span>
              <livewire:shop.currency-selector theme="side" />
            </div>
            <a class="lia-side__link" href="{{ route('shop.compare') }}"><i class="ti-control-shuffle" aria-hidden="true"></i>Comparer</a>
            @auth
              <a class="lia-side__link" href="{{ route('account.dashboard') }}"><i class="ti-user" aria-hidden="true"></i>Mon compte</a>
            @else
              <a class="lia-side__link" href="{{ route('account.login') }}"><i class="ti-user" aria-hidden="true"></i>Connexion</a>
            @endauth
            <p class="lia-side__place"><i class="ti-mobile" aria-hidden="true"></i>Kinshasa, RDC</p>
          </div>
        </div>
        <ul class="navbar-nav attr-nav align-items-center">
          <li class="dropdown">
            @auth
              <a
                class="nav-link"
                href="#"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Mon espace client"
                title="Mon espace client"
              >
                <i class="ti-user"></i>
              </a>
              <div class="dropdown-menu dropdown-menu-end account_dropdown_box">
                <ul class="list-unstyled mb-0 py-2">
                  <li>
                    <a class="dropdown-item" href="{{ route('account.dashboard') }}">Espace client</a>
                  </li>
                  <li>
                    <a class="dropdown-item" href="{{ route('account.orders') }}">Mes commandes</a>
                  </li>
                  <li>
                    <a class="dropdown-item" href="{{ route('account.favorites') }}">Mes favoris</a>
                  </li>
                  <li>
                    <form method="POST" action="{{ route('account.logout') }}">
                      @csrf
                      <button type="submit" class="dropdown-item border-0 bg-transparent w-100 text-start">
                        Déconnexion
                      </button>
                    </form>
                  </li>
                </ul>
              </div>
            @else
              <a
                class="nav-link"
                href="{{ route('account.login') }}"
                aria-label="Connexion"
                title="Connexion"
              >
                <i class="ti-user"></i>
              </a>
            @endauth
          </li>
          <livewire:shop.cart-icon theme="shopwise" />
        </ul>
      </nav>
    </div>
  </div>
</header>

{{-- Téléphone et tablette : le menu s'ouvre en panneau latéral, avec la devise, Comparer et le compte. --}}
<style>
  @media (max-width: 991.98px) {
    .header_wrap .navbar { position: static; }
    .header_wrap .lia-side { position: fixed; top: 0; right: 0; bottom: 0; left: auto; z-index: 1060; width: min(86vw, 360px); height: auto !important; max-height: none !important;
      display: block !important; overflow-y: auto; overscroll-behavior: contain; padding: 0 22px 28px; background: #ffffff;
      transform: translateX(105%); visibility: hidden; transition: transform .3s ease, visibility 0s linear .3s; }
    .header_wrap .lia-side.show { transform: none; visibility: visible; transition: transform .3s ease; box-shadow: 0 0 0 100vmax rgba(13, 11, 9, .55); }
    .lia-side__head { display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 2; margin: 0 -22px 8px; padding: 16px 22px;
      background: #0d0b09; color: #f7f0e4; }
    .lia-side__title { font-weight: 700; letter-spacing: .12em; text-transform: uppercase; font-size: 14px; }
    .lia-side__close { width: 40px; height: 40px; border: 1px solid rgba(247, 240, 228, .4); border-radius: 50%; background: transparent; color: #f7f0e4; font-size: 26px; line-height: 1; }
    .header_wrap .lia-side .navbar-nav > li { border-bottom: 1px solid #eee; }
    .header_wrap .lia-side .navbar-nav > li > .nav-link { padding: 14px 0; color: #0d0b09; }
    .header_wrap .lia-side .dropdown-menu { position: static !important; transform: none !important; width: 100%; box-shadow: none; border: 0; padding: 0 0 10px; }
    .header_wrap .lia-side .mega-menu-col { width: 100%; }
    .header_wrap .lia-side .header-banner { display: none; }
    .lia-side__extra { display: grid; gap: 4px; margin-top: 18px; padding-top: 16px; border-top: 2px solid #C5A059; }
    .lia-side__row, .lia-side__link, .lia-side__place { display: flex; align-items: center; gap: 10px; min-height: 46px; margin: 0; color: #0d0b09 !important; font-weight: 500; }
    .lia-side__label { min-width: 64px; color: #6b6257; font-size: 14px; }
    .lia-side__row select { min-width: 110px; height: 40px; padding: 0 10px; border: 1px solid #C5A059; border-radius: 8px; background: #fff; color: #0d0b09; font-weight: 600; }
    .lia-side__link i, .lia-side__place i { color: #9a7634; width: 20px; text-align: center; }
    .lia-side__place { color: #6b6257 !important; font-size: 14px; }
  }
</style>
<script>
  (function () {
    if (window.liaSideMenu) { return; }
    window.liaSideMenu = true;
    document.addEventListener('click', function (event) {
      var panel = document.getElementById('navbarSupportedContent');
      var toggler = document.querySelector('.navbar-toggler[data-bs-target="#navbarSupportedContent"]');
      if (!panel || !toggler || !panel.classList.contains('show') || window.innerWidth >= 992) { return; }
      var close = event.target.closest('[data-lia-side-close]');
      var outside = !panel.contains(event.target) && !toggler.contains(event.target);
      if (close || outside) { toggler.click(); }
    });
    document.addEventListener('keydown', function (event) {
      var panel = document.getElementById('navbarSupportedContent');
      if (event.key === 'Escape' && panel && panel.classList.contains('show') && window.innerWidth < 992) {
        document.querySelector('.navbar-toggler[data-bs-target="#navbarSupportedContent"]').click();
      }
    });
  })();
</script>
