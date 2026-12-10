<?php

/**
 * Optimisations de chargement du thème enfant (CSS, icônes, polices, connexions externes).
 *
 * Retour arrière sans redéployer, dans wp-config.php :
 * - define('OCADE_CHILD_CSS_LEGACY', true);      recharge l'ancienne feuille unique (styles/legacy/main.min.css), icônes comprises ;
 * - define('OCADE_CHILD_ICONES', 'toujours');    charge la feuille d'icônes sur toutes les pages, sans détection ;
 * - define('OCADE_CHILD_SANS_PRELOAD', true);    retire le préchargement des polices et les préconnexions.
 */

namespace OcadeChild;

if (!defined('ABSPATH')) exit;

/**
 * URL d'un fichier du thème enfant, avec sa date de modification en paramètre « v ».
 * « v » et non « ver » : certaines versions du thème parent retirent « ver » de toutes les URL.
 */
function url_versionnee($chemin) {
  return add_query_arg('v', filemtime(get_stylesheet_directory() . $chemin), get_stylesheet_directory_uri() . $chemin);
}

/** L'interrupteur de retour à l'ancienne feuille unique est-il activé ? */
function css_legacy() {
  return defined('OCADE_CHILD_CSS_LEGACY') && OCADE_CHILD_CSS_LEGACY
    && file_exists(get_stylesheet_directory() . '/styles/legacy/main.min.css');
}

/** Un contenu contient-il une icône du thème (classe « icon »), ou un bloc qui peut en afficher une ? */
function contenu_avec_icone($contenu) {
  return (bool) preg_match('~(?<![\w-])icon(?![\w-])|wp:(?:block|shortcode)\s|wp:ocade-blocks/search-autocompletion~', (string) $contenu);
}

/** La page demandée a-t-elle besoin de la feuille d'icônes ? Dans le doute : oui. */
function icones_necessaires() {
  if (defined('OCADE_CHILD_ICONES') && OCADE_CHILD_ICONES === 'toujours') return true;

  // Listes, recherche, 404… : le contenu n'est pas connu à l'avance.
  if (!is_singular()) return true;

  $contenus = [get_post_field('post_content', get_queried_object_id(), 'raw')];

  // En-tête et pied de page du thème parent (types de contenu « header » et « footer »), même requête que header.php et footer.php.
  foreach (['header', 'footer'] as $type) {
    foreach (get_posts(['post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => 1, 'suppress_filters' => false]) as $gabarit) {
      $contenus[] = $gabarit->post_content;
    }
  }

  return (bool) apply_filters('ocade_child_icones_necessaires', contenu_avec_icone(implode("\n", $contenus)));
}

/** Enregistre la feuille d'icônes et la charge dans le <head> si la page en a besoin. */
function enqueue_icones() {
  if (css_legacy() || !file_exists(get_stylesheet_directory() . '/styles/css/icons.min.css')) return;

  wp_register_style('front-icons', url_versionnee('/styles/css/icons.min.css'), ['front-style-main'], null);
  if (icones_necessaires()) wp_enqueue_style('front-icons');
}

/** Filet de sécurité : une icône affichée sans avoir été prévue (bloc dynamique, code court…) charge quand même la feuille. */
function assurer_icones($html) {
  if (
    wp_style_is('front-icons', 'registered') && !wp_style_is('front-icons', 'enqueued')
    && preg_match('~class=["\'](?:[^"\']*\s)?icon[\s"\']~', (string) $html)
  ) wp_enqueue_style('front-icons');

  return $html;
}
add_filter('render_block', __NAMESPACE__ . '\assurer_icones', 99);
add_filter('the_content', __NAMESPACE__ . '\assurer_icones', 99);

/** Précharge les polices visibles dès l'ouverture de la page (chemins relatifs au dossier fonts/ du thème enfant). */
add_action('wp_head', function () {
  if (defined('OCADE_CHILD_SANS_PRELOAD') && OCADE_CHILD_SANS_PRELOAD) return;

  foreach ((array) apply_filters('ocade_child_polices_prechargees', POLICES_PRECHARGEES) as $police) {
    if (!file_exists(get_stylesheet_directory() . '/fonts/' . $police)) continue;
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_stylesheet_directory_uri() . '/fonts/' . $police));
  }
}, 1);

/** Ouvre à l'avance la connexion vers les domaines externes réellement utilisés. WordPress retire les doublons. */
add_filter('wp_resource_hints', function ($urls, $type) {
  if ($type !== 'preconnect' || (defined('OCADE_CHILD_SANS_PRELOAD') && OCADE_CHILD_SANS_PRELOAD)) return $urls;

  return array_merge($urls, (array) apply_filters('ocade_child_preconnexions', PRECONNEXIONS));
}, 10, 2);
