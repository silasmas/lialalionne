#!/bin/bash
# Copie la version EN LIGNE des fichiers FlexPay (et des pages d'admin qui parlent de FlexPay)
# dans une branche « serveur-flexpay » du dépôt, puis la pousse sur GitHub, pour que Claude
# adapte le shop FlexPay sans écraser ce qui a été fait sur le serveur. Rien n'est modifié
# sur le site en ligne. Aucun .env n'est copié.
# Usage : bash scripts/envoyer-version-serveur-flexpay.sh   (depuis ~/lialalionne-src)
set -u
SRC="$(cd "$(dirname "$0")/.." && pwd)"
P="${1:-$HOME/domains/lialalionne.com/public_html}"
cd "$SRC" || exit 1
git diff --quiet && git diff --cached --quiet || { echo "ARRET : le dépôt ~/lialalionne-src a des modifications en cours."; exit 1; }

START="$(git rev-parse --abbrev-ref HEAD)"
git checkout -q -B serveur-flexpay || exit 1

FILES="app/Services/FlexPayService.php app/Services/SiteSettingsService.php app/Services/PaymentService.php app/Filament/Pages/ShopSettings.php config/services.php"
FILES="$FILES $(cd "$P" && grep -rlis "flexpay" app/Filament app/Livewire app/Http app/Services resources/views 2>/dev/null | grep -v '\.env' | tr '\n' ' ')"

for f in $FILES; do
  [ -f "$P/$f" ] || continue
  mkdir -p "$(dirname "$f")"
  cp "$P/$f" "$f"
  git add "$f"
done

git -c user.name="SDev" -c user.email="contact@silasmas.com" commit -q -m "Version du serveur (fichiers FlexPay), pour adapter le shop FlexPay" || echo "Aucune différence avec le dépôt."
git push -q -f origin serveur-flexpay && echo "ENVOYE : branche serveur-flexpay sur GitHub." || echo "ECHEC de l'envoi sur GitHub."
git checkout -q "$START"
