<?php

namespace OcadeChild;

/** Polices préchargées : le texte (Roboto) et les titres (Roboto Slab). À adapter si le site change de police. */
const POLICES_PRECHARGEES = [
  '400_Roboto_KFOmCnqEu92Fr1Mu4mxK.woff2',
  '700_Roboto_Slab_BngMUXZYTXPIvIBgJJSb6ufN5qU.woff2',
];

/** Domaines externes auxquels se connecter à l'avance (ex. 'https://stats-agence.graciet-co.fr' pour Matomo, seulement si le site l'utilise). */
const PRECONNEXIONS = [];

require_once get_stylesheet_directory() . '/includes/functions/Performance.php';

/** Charge les styles dans le front du site. */
function enqueue_front_styles()
{
  $stylesheet_dir = get_stylesheet_directory();

  // Retour arrière : OCADE_CHILD_CSS_LEGACY recharge l'ancienne feuille unique (voir includes/functions/Performance.php).
  $feuille = css_legacy() ? '/styles/legacy/main.min.css' : '/styles/css/main.min.css';
  if (file_exists($stylesheet_dir . $feuille)) {
    wp_enqueue_style('front-style-main', url_versionnee($feuille), [], null);
    enqueue_icones();
  }
  if (file_exists($stylesheet_dir . '/fonts/fonts.css')) {
    wp_enqueue_style('front-fonts', url_versionnee('/fonts/fonts.css'), [], null); /** Pas minifié */
  }
}
add_action('wp_enqueue_scripts', 'OcadeChild\enqueue_front_styles');

/** Charger du CSS dans l'editeur gutenberg en prenant le nom des fichiers générer dans le dossier css de ocade-child */
function enqueue_editor_styles()
{
  $stylesheet_dir = get_stylesheet_directory();

  if (file_exists($stylesheet_dir . '/styles/css/main-editor.min.css')) {
    /** main-editor.min.css est un  */
    wp_enqueue_style('editor-style-main', url_versionnee('/styles/css/main-editor.min.css'), [], null);
  }
  if (file_exists($stylesheet_dir . '/fonts/fonts.css')) {
    wp_enqueue_style('editor-fonts', url_versionnee('/fonts/fonts.css'), [], null);
    /** Pas minifié */
  }
}
add_action('enqueue_block_editor_assets', 'OcadeChild\enqueue_editor_styles');


function enqueue_child_theme_scripts()
{
  wp_enqueue_script(
    'mega-menu-script', // Handle unique du script
    get_stylesheet_directory_uri() . '/scripts/mega-menu.js', // Chemin vers le script
    array('jquery'), // Dépendances, si tu utilises jQuery par exemple
    null, // Version du script (null pour la version actuelle)
    // En pied de page et différé. Retour arrière dans wp-config.php : define('OCADE_CHILD_SANS_DEFER', true);
    defined('OCADE_CHILD_SANS_DEFER') && OCADE_CHILD_SANS_DEFER ? true : ['in_footer' => true, 'strategy' => 'defer']
  );
}
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_child_theme_scripts');
