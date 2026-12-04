#!/bin/bash
# Installe sur le serveur : shop FlexPay (code shop, jeton et adresses dans l'admin).
# Un fichier n'est remplacé que s'il est identique à la version du dépôt qu'il remplace ;
# sinon il est laissé tel quel et signalé (le serveur a ses propres modifications).
# Usage : bash scripts/installer-shop-flexpay.sh   (depuis ~/lialalionne-src)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
BASE=ae18347
cd "$SRC" || exit 1
skipped=""
installed=""

same_as_base() { git show "$BASE:$1" | cmp -s - "$P/$1" || cmp -s "$1" "$P/$1"; }
put() { cmp -s "$1" "$P/$1" || { cp "$P/$1" "$P/$1.avant-shop"; cp "$1" "$P/$1"; installed="$installed $(basename "$1")"; }; }

# Les quatre fichiers vont ensemble : sans l'un d'eux, le code shop ne part pas.
FILES="app/Services/FlexPayService.php app/Services/SiteSettingsService.php app/Filament/Pages/ShopSettings.php config/services.php"
ok=1
for f in $FILES; do
  same_as_base "$f" || { ok=0; skipped="$skipped $f"; }
done

if [ "$ok" = 1 ]; then
  for f in $FILES; do put "$f"; done
fi

cd "$P" || exit 1
for f in app/Services/FlexPayService.php app/Services/SiteSettingsService.php app/Filament/Pages/ShopSettings.php config/services.php; do
  php -l "$f" > /dev/null || { echo "ARRET : erreur de syntaxe dans $f"; exit 1; }
done
php artisan optimize:clear > /dev/null

if [ "$ok" = 1 ]; then
  echo "SHOP FLEXPAY OK :${installed:- rien à changer}"
  echo "Admin → Paramètres boutique → Paiements : code marchand, code shop, jeton, adresses."
else
  echo "SHOP FLEXPAY NON INSTALLE : ces fichiers sont différents sur le serveur ->$skipped"
  echo "Rien n'a été remplacé. Envoyez ce message à Claude."
fi
