#!/bin/bash
# Installe sur le serveur : encarts sous la bannière, témoignages (table + admin), menu Produits.
# Ne remplace un fichier existant que s'il est identique à la version du dépôt qu'il remplace.
# Usage : bash scripts/installer-accueil.sh   (depuis ~/lialalionne-src)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
BASE=8768daa
cd "$SRC" || exit 1

for f in app/Livewire/Shop/HomePage.php resources/views/livewire/shop/home-page.blade.php; do
  if ! git show "$BASE:$f" | cmp -s - "$P/$f" && ! cmp -s "$f" "$P/$f"; then
    echo "ARRET : $f est différent sur le serveur. Rien n'a été modifié."
    exit 1
  fi
done

for f in app/Livewire/Shop/HomePage.php resources/views/livewire/shop/home-page.blade.php; do
  cmp -s "$f" "$P/$f" || { cp "$P/$f" "$P/$f.avant-accueil"; cp "$f" "$P/$f"; }
done

mkdir -p "$P/app/Filament/Resources/Testimonials" "$P/resources/views/livewire/shop/partials"
cp -r app/Filament/Resources/Testimonials/. "$P/app/Filament/Resources/Testimonials/"
cp app/Models/Testimonial.php "$P/app/Models/"
cp app/Enums/TestimonialSource.php "$P/app/Enums/"
cp database/migrations/2026_12_02_000001_create_testimonials_table.php "$P/database/migrations/"
cp resources/views/livewire/shop/partials/home-duo.blade.php resources/views/livewire/shop/partials/home-testimonials.blade.php "$P/resources/views/livewire/shop/partials/"

php scripts/barre-du-haut.php "$P/resources/views/layouts/partials/shopwise/head-styles.blade.php"

cd "$P" || exit 1
php artisan migrate --force --path=database/migrations/2026_12_02_000001_create_testimonials_table.php
php artisan optimize:clear > /dev/null && echo "ACCUEIL OK"
