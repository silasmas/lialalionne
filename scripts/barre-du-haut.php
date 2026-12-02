<?php

/**
 * Ajoute au fichier de styles du serveur le texte clair de la barre du haut, sans toucher au reste
 * (le fichier du serveur est plus récent que celui du dépôt).
 * Usage : php scripts/barre-du-haut.php /chemin/vers/head-styles.blade.php
 */
$file = $argv[1] ?? '';

if (!is_file($file)) {
  exit("Fichier introuvable : {$file}\n");
}

$source = file_get_contents($file);

$blocks = [
  'Barre du haut : fond noir' => <<<'CSS'

    /* Barre du haut : fond noir, donc texte clair (sinon l'adresse, « Comparer » et « Mon compte » sont invisibles). */
    .top-header .contact_detail li,
    .top-header .contact_detail li span,
    .top-header .contact_detail li i,
    .top-header .header_list li a,
    .top-header .header_list li a span,
    .top-header .header_list li a i {
      color: #f7f0e4 !important;
    }

    .top-header .header_list li a:hover,
    .top-header .header_list li a:hover span,
    .top-header .header_list li a:hover i {
      color: #C5A059 !important;
    }

    .top-header .header_list > li::before {
      background-color: rgba(247, 240, 228, .35);
    }

CSS,
  'Sélecteur de monnaie : un libellé' => <<<'CSS'

    /* Sélecteur de monnaie : un libellé et un cadre doré, pour qu'on voie qu'il se clique. */
    .top-header .d-flex > div:first-child {
      display: flex;
      align-items: center;
    }

    .top-header .d-flex > div:first-child::before {
      content: 'Devise';
      color: #f7f0e4;
      font-size: 13px;
      margin-right: 8px;
      opacity: .85;
    }

    .top-header .dd.ddcommon {
      width: auto !important;
      min-width: 92px;
      border: 1px solid #C5A059;
      border-radius: 999px;
      padding: 2px 26px 2px 14px;
      cursor: pointer;
      background: transparent;
    }

    .top-header .dd.ddcommon:hover {
      background: rgba(197, 160, 89, .18);
    }

    .top-header .ddcommon .ddTitle .ddlabel {
      color: #f7f0e4 !important;
      font-weight: 600;
    }

    .top-header .ddcommon .ddArrow::before {
      color: #C5A059 !important;
    }

CSS,
  'Sélection vedette » : la photo' => <<<'CSS'

    /* Fenêtre « Sélection vedette » : la photo du produit passait derrière le fond noir. */
    .featured-welcome-media .featured-welcome-image {
      position: relative;
      z-index: 0 !important;
    }

CSS,
  'Menu Produits : un nom de produit long' => <<<'CSS'

    /* Menu Produits : un nom de produit long passe à la ligne au lieu de déborder sur la colonne voisine. */
    .mega-menu .mega-menu-col .dropdown-item {
      white-space: normal;
      overflow-wrap: anywhere;
      line-height: 1.35;
    }

CSS,
];

$missing = array_filter($blocks, fn (string $marker): bool => !str_contains($source, $marker), ARRAY_FILTER_USE_KEY);

if ($missing === []) {
  exit("Déjà installé, rien à faire.\n");
}

$at = strripos($source, '</style>');

if ($at === false) {
  exit("ARRET : pas de balise </style> dans ce fichier, rien n'a été modifié.\n");
}

copy($file, $file.'.avant-barre-'.date('His'));
file_put_contents($file, substr($source, 0, $at).ltrim(implode('', $missing), "\n").'  '.substr($source, $at));

echo "barre OK : ".count($missing)." bloc(s) ajouté(s)\n";
