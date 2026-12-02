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

if (str_contains($source, 'Barre du haut : fond noir')) {
  exit("Déjà installé, rien à faire.\n");
}

$css = <<<'CSS'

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

CSS;

$at = strripos($source, '</style>');

if ($at === false) {
  exit("ARRET : pas de balise </style> dans ce fichier, rien n'a été modifié.\n");
}

copy($file, $file.'.avant-barre');
file_put_contents($file, substr($source, 0, $at).ltrim($css, "\n").'  '.substr($source, $at));

echo "barre OK (sauvegarde : ".basename($file).".avant-barre)\n";
