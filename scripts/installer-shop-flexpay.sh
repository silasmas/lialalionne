#!/bin/bash
# Installe sur le serveur : code shop FlexPay (Installation → FlexPay) et paiements avec shop_code.
# Part de la version en ligne envoyée le 04/12/2026 (branche serveur-flexpay, commit 2469d21) :
# un fichier n'est remplacé que s'il est encore identique à cette version (ou déjà à jour),
# sinon rien n'est touché et c'est signalé. Une copie .avant-shop est gardée.
# Usage : bash scripts/installer-shop-flexpay.sh   (depuis ~/lialalionne-src, après git pull)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
BASE=2469d21
cd "$SRC" || exit 1
git cat-file -e "$BASE^{commit}" 2>/dev/null || git fetch -q origin serveur-flexpay || { echo "ARRET : version de référence introuvable (git fetch origin serveur-flexpay)"; exit 1; }

FILES="app/Services/FlexPayService.php app/Services/SiteSettingsService.php app/Services/EnvironmentFileService.php app/Filament/Pages/SystemSetup.php config/services.php"
skipped=""
for f in $FILES; do
  # Accepté : version envoyée du serveur, première installation du shop (09d1786), ou déjà à jour.
  git show "$BASE:$f" | cmp -s - "$P/$f" || git show "09d1786:$f" | cmp -s - "$P/$f" || cmp -s "$f" "$P/$f" || skipped="$skipped $f"
done

if [ -n "$skipped" ]; then
  echo "SHOP FLEXPAY NON INSTALLE : ces fichiers ont changé sur le serveur depuis l'envoi ->$skipped"
  echo "Rien n'a été remplacé. Envoyez ce message à Claude."
  exit 1
fi

for f in $FILES; do
  cmp -s "$f" "$P/$f" || { cp "$P/$f" "$P/$f.avant-shop"; cp "$f" "$P/$f"; }
done

cd "$P" || exit 1
for f in $FILES; do
  php -l "$f" > /dev/null || { echo "ARRET : erreur de syntaxe dans $f — remettez $f.avant-shop"; exit 1; }
done
php artisan optimize:clear > /dev/null
echo "SHOP FLEXPAY OK : Installation → FlexPay → « FlexPay — Code shop »."
