#!/bin/bash
# Installe sur le serveur : icônes à jour des réseaux sociaux, emplacement des logos Mobile Money,
# mention « Site conçu par SDev ». Un fichier n'est remplacé que s'il est identique à la version
# du dépôt qu'il remplace.
# Usage : bash scripts/installer-pied-de-page.sh   (depuis ~/lialalionne-src)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
BASE=c731a0b
cd "$SRC" || exit 1

for f in app/Services/SiteSettingsService.php resources/views/layouts/partials/shopwise/footer.blade.php; do
  if ! git show "$BASE:$f" | cmp -s - "$P/$f" && ! cmp -s "$f" "$P/$f"; then
    echo "ARRET : $f est différent sur le serveur. Rien n'a été modifié."
    exit 1
  fi
done

PUB="$(dirname "$(find "$P" -maxdepth 3 -type d -name shopwise | head -1)")"
mkdir -p "$PUB/assets/fonts" "$PUB/assets/paiement"
cp public/assets/fonts/fa6-brands-400.woff2 public/assets/fonts/fa6-LICENSE.txt "$PUB/assets/fonts/"
cp -n public/assets/paiement/LISEZMOI.txt "$PUB/assets/paiement/"

for f in app/Services/SiteSettingsService.php resources/views/layouts/partials/shopwise/footer.blade.php; do
  cmp -s "$f" "$P/$f" || { cp "$P/$f" "$P/$f.avant-pied"; cp "$f" "$P/$f"; }
done

cd "$P" || exit 1
php artisan optimize:clear > /dev/null && echo "PIED DE PAGE OK (logos Mobile Money à déposer dans : $PUB/assets/paiement)"
