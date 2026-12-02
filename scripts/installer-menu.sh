#!/bin/bash
# Installe sur le serveur : menu latéral (téléphone, tablette), réseaux sociaux réglables,
# moyens de paiement du pied de page, page Comparer.
# Un fichier n'est remplacé que s'il est identique à la version du dépôt qu'il remplace ;
# sinon il est laissé tel quel et signalé.
# Usage : bash scripts/installer-menu.sh   (depuis ~/lialalionne-src)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
BASE=f8e8670
cd "$SRC" || exit 1
skipped=""

same_as_base() { git show "$BASE:$1" | cmp -s - "$P/$1" || cmp -s "$1" "$P/$1"; }
put() { cmp -s "$1" "$P/$1" || { cp "$P/$1" "$P/$1.avant-menu"; cp "$1" "$P/$1"; }; }

# Réglages et page de réglages vont ensemble.
if same_as_base app/Services/SiteSettingsService.php && same_as_base app/Filament/Pages/ShopSettings.php; then
  put app/Services/SiteSettingsService.php
  put app/Filament/Pages/ShopSettings.php
else
  skipped="$skipped reglages-reseaux-sociaux"
fi

# Page Comparer : la classe et sa vue vont ensemble.
if same_as_base app/Livewire/Shop/ComparePage.php && same_as_base resources/views/livewire/shop/compare-page.blade.php; then
  put app/Livewire/Shop/ComparePage.php
  put resources/views/livewire/shop/compare-page.blade.php
else
  skipped="$skipped page-comparer"
fi

for f in resources/views/layouts/partials/shopwise/header.blade.php resources/views/layouts/partials/shopwise/footer.blade.php; do
  if same_as_base "$f"; then put "$f"; else skipped="$skipped $(basename "$f")"; fi
done

cd "$P" || exit 1
php -l app/Services/SiteSettingsService.php > /dev/null || { echo "ARRET : erreur de syntaxe"; exit 1; }
php artisan optimize:clear > /dev/null
if [ -n "$skipped" ]; then
  echo "MENU PARTIEL : non installé car différent sur le serveur ->$skipped"
else
  echo "MENU OK"
fi
