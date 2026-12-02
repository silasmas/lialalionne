<?php

namespace Tests\Feature;

use App\Enums\SlideMediaType;
use App\Models\HomeSlide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests des slides d'accueil (photo, vidéo, visibilité admin).
 */
class HomeSlideTest extends TestCase
{
  use RefreshDatabase;

  /**
   * Vérifie le repli photo historique quand aucun slide n'est en base.
   *
   * @return void
   */
  public function testHomePageFallsBackToDefaultPhotoSlides(): void
  {
    $this->get(route('home'))
      ->assertOk()
      ->assertSee('La Purge Fessier')
      ->assertSee('Sublimez vos formes');
  }

  /**
   * Vérifie que le modèle « Cinéma » ne s'affiche que s'il est choisi dans l'admin, avec les mêmes bannières.
   *
   * @return void
   */
  public function testCinemaSliderTemplateReplacesTheClassicOneOnlyWhenChosen(): void
  {
    $this->get(route('home'))
      ->assertOk()
      ->assertSee('shop_banner_slider', false)
      ->assertDontSee('data-lia-cine', false);

    app(\App\Services\SiteSettingsService::class)->setMany(['home_slider_template' => 'cinema']);

    $this->get(route('home'))
      ->assertOk()
      ->assertSee('data-lia-cine', false)
      ->assertSee('La Purge Fessier')
      ->assertSee('Sublimez vos formes')
      ->assertDontSee('shop_banner_slider', false);

    app(\App\Services\SiteSettingsService::class)->setMany(['home_slider_template' => 'inconnu']);

    $this->get(route('home'))->assertOk()->assertSee('shop_banner_slider', false);
  }

  /**
   * Vérifie que le formulaire propose les pages, les catégories et les produits actifs comme liens de bouton.
   *
   * @return void
   */
  public function testSlideFormListsThePagesCategoriesAndProductsAsButtonLinks(): void
  {
    $category = \App\Models\Category::query()->create(['name' => 'Soins corps', 'slug' => 'soins-corps', 'is_active' => true]);
    $base = ['category_id' => $category->id, 'price' => 22, 'stock' => 5, 'track_stock' => true];
    \App\Models\Product::query()->create($base + ['name' => 'Bio Maca', 'slug' => 'bio-maca', 'sku' => 'T-1', 'is_active' => true]);
    \App\Models\Product::query()->create($base + ['name' => 'Ancien produit', 'slug' => 'ancien', 'sku' => 'T-2', 'is_active' => false]);

    $options = \App\Filament\Resources\HomeSlides\Schemas\HomeSlideForm::linkOptions();

    $this->assertSame('Boutique (tous les produits)', $options['Pages du site']['/boutique']);
    $this->assertSame('Catégorie — Soins corps', $options['Catégories']['/boutique?categorie='.$category->id]);
    $this->assertSame('Produit — Bio Maca', $options['Produits']['/produits/bio-maca']);
    $this->assertArrayNotHasKey('/produits/ancien', $options['Produits']);
  }

  /**
   * Vérifie que l'accueil n'affiche que les témoignages visibles saisis dans l'admin, avec leur provenance.
   *
   * @return void
   */
  public function testHomePageShowsOnlyPublishedTestimonialsWithTheirSource(): void
  {
    $this->get(route('home'))
      ->assertOk()
      ->assertDontSee('Nos clientes témoignent')
      ->assertDontSee('Marie Kabila');

    \App\Models\Testimonial::query()->create([
      'author_name' => '@grace_kin',
      'content' => 'Livrée en deux jours, je recommande.',
      'source' => 'tiktok',
      'source_url' => 'https://www.tiktok.com/@grace_kin/video/1',
    ]);
    \App\Models\Testimonial::query()->create([
      'author_name' => 'Brouillon',
      'content' => 'Pas encore validé.',
      'source' => 'facebook',
      'source_url' => 'javascript:alert(1)',
      'is_active' => false,
    ]);

    $this->get(route('home'))
      ->assertOk()
      ->assertSee('Nos clientes témoignent')
      ->assertSee('Vu sur TikTok')
      ->assertSee('Livrée en deux jours, je recommande.')
      ->assertSee('https://www.tiktok.com/@grace_kin/video/1', false)
      ->assertDontSee('Pas encore validé.')
      ->assertDontSee('javascript:alert', false);
  }

  /**
   * Vérifie que le pied de page n'affiche que les réseaux sociaux renseignés, et les bons moyens de paiement.
   *
   * @return void
   */
  public function testFooterShowsConfiguredSocialLinksAndLocalPaymentMeans(): void
  {
    $this->get(route('home'))
      ->assertOk()
      ->assertDontSee('social_white lia-social', false)
      ->assertSee('Orange Money')
      ->assertDontSee('paypal.png', false)
      ->assertDontSee('discover.png', false)
      ->assertDontSee('amarican_express.png', false);

    app(\App\Services\SiteSettingsService::class)->setMany([
      'social_facebook_url' => 'https://facebook.com/lialalionne',
      'social_x_url' => 'https://x.com/lialalionne',
      'social_tiktok_url' => 'pas-un-lien',
    ]);

    $this->get(route('home'))
      ->assertOk()
      ->assertSee('https://facebook.com/lialalionne', false)
      ->assertSee('https://x.com/lialalionne', false)
      ->assertDontSee('pas-un-lien', false);
  }

  /**
   * Vérifie que la page Comparer vide explique quoi faire et peut se remplir avec les produits vedettes.
   *
   * @return void
   */
  public function testEmptyComparePageExplainsAndCanStartWithFeaturedProducts(): void
  {
    $category = \App\Models\Category::query()->create(['name' => 'Soins corps', 'slug' => 'soins-corps', 'is_active' => true]);
    \App\Models\Product::query()->create(['category_id' => $category->id, 'price' => 22, 'stock' => 5, 'track_stock' => true,
      'name' => 'Bio Maca', 'slug' => 'bio-maca', 'sku' => 'T-1', 'is_active' => true, 'is_featured' => true]);

    $this->get(route('shop.compare'))->assertOk()->assertSee('pas encore choisi de produits à comparer');

    \Livewire\Livewire::test(\App\Livewire\Shop\ComparePage::class)
      ->call('compareFeatured')
      ->assertSee('Bio Maca')
      ->assertDontSee('pas encore choisi de produits à comparer');
  }

  /**
   * Vérifie qu'un slide vidéo d'animation est rendu sur l'accueil.
   *
   * @return void
   */
  public function testHomePageRendersActiveVideoSlide(): void
  {
    HomeSlide::query()->create([
      'media_type' => SlideMediaType::Video,
      'video_path' => 'home-slides/animation.mp4',
      'poster_path' => 'shopwise/assets/images/banner1.jpg',
      'kicker' => 'Nouvelle campagne',
      'title' => 'Vidéo d\'animation Lialalionne',
      'button_label' => 'Découvrir',
      'button_url' => '/boutique',
      'sort_order' => 1,
      'is_active' => true,
    ]);

    $this->get(route('home'))
      ->assertOk()
      ->assertSee('banner_slide_video', false)
      ->assertSee('home-slides/animation.mp4', false)
      ->assertSee('Découvrir')
      ->assertDontSee('La Purge Fessier');
  }

  /**
   * Vérifie qu'un slide inactif n'apparaît pas.
   *
   * @return void
   */
  public function testInactiveSlideIsHiddenOnHomePage(): void
  {
    HomeSlide::query()->create([
      'media_type' => SlideMediaType::Image,
      'image_path' => 'shopwise/assets/images/banner2.jpg',
      'title' => 'Slide masqué',
      'sort_order' => 1,
      'is_active' => false,
    ]);

    HomeSlide::query()->create([
      'media_type' => SlideMediaType::Image,
      'image_path' => 'shopwise/assets/images/banner1.jpg',
      'title' => 'Slide visible',
      'sort_order' => 2,
      'is_active' => true,
    ]);

    $this->get(route('home'))
      ->assertOk()
      ->assertSee('Slide visible')
      ->assertDontSee('Slide masqué');
  }

  /**
   * Vérifie la normalisation du lien bouton.
   *
   * @return void
   */
  public function testButtonHrefNormalizesRelativeUrls(): void
  {
    $slide = HomeSlide::make([
      'button_label' => 'Voir',
      'button_url' => 'boutique',
    ]);

    $this->assertSame('/boutique', $slide->buttonHref());
  }
}
