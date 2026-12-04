#!/bin/bash
# Installe sur le serveur : vérification Mobile Money FlexPay plus fiable (bonne adresse de
# vérification trouvée seule, refus de l'opérateur détecté, page qui ne reste plus bloquée),
# avec le shop FlexPay et le jeton nettoyé des versions précédentes.
# Un fichier n'est remplacé que s'il est identique à une version connue du dépôt (sinon rien
# n'est touché et c'est signalé). Une copie .avant-verif est gardée.
# La page du paiement (vue Blade) n'est pas touchée : elle a ses propres modifications sur le
# serveur ; l'arrêt des vérifications après un refus se fait côté PHP.
# Usage : bash scripts/installer-verification-paiement.sh   (depuis ~/lialalionne-src, après git pull)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
KNOWN="2469d21 ae18347 09d1786 1d519e3"
cd "$SRC" || exit 1
git fetch -q origin serveur-flexpay 2>/dev/null

FILES="app/Services/FlexPayService.php app/Services/PaymentService.php app/Services/SiteSettingsService.php app/Services/EnvironmentFileService.php app/Filament/Pages/SystemSetup.php app/Livewire/Shop/CheckoutPage.php app/Services/BotCommerceService.php config/services.php"

known_version() {
  cmp -s "$1" "$P/$1" && return 0
  for c in $KNOWN; do
    git show "$c:$1" 2>/dev/null | cmp -s - "$P/$1" && return 0
  done
  return 1
}

skipped=""
for f in $FILES; do known_version "$f" || skipped="$skipped $f"; done

if [ -n "$skipped" ]; then
  echo "VERIFICATION NON INSTALLEE : ces fichiers ont été modifiés sur le serveur ->$skipped"
  echo "Rien n'a été remplacé. Envoyez ce message à Claude."
  exit 1
fi

for f in $FILES; do
  cmp -s "$f" "$P/$f" || { cp "$P/$f" "$P/$f.avant-verif"; cp "$f" "$P/$f"; }
done

cd "$P" || exit 1
for f in $FILES; do
  case "$f" in *.php) php -l "$f" > /dev/null || { echo "ARRET : erreur de syntaxe dans $f — remettez $f.avant-verif"; exit 1; };; esac
done
php artisan optimize:clear > /dev/null
echo "VERIFICATION OK : refaites un paiement Mobile Money d'essai."
