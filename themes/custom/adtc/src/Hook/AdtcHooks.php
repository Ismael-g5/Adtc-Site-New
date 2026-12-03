<?php

namespace Drupal\adtc\Hook;

use Drupal\block\Entity\Block;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for adtc.
 */
class AdtcHooks {
  /**
   * @file
   * Functions to support theming.
   */

  /**
   * Implements hook_preprocess_image_widget().
   */
  #[Hook('preprocess_image_widget')]
  public function preprocessImageWidget(array &$variables): void {
    $data = &$variables['data'];
    // This prevents image widget templates from rendering preview container
    // HTML to users that do not have permission to access these previews.
    // @todo revisit in https://drupal.org/node/953034
    // @todo revisit in https://drupal.org/node/3114318
    if (isset($data['preview']['#access']) && $data['preview']['#access'] === FALSE) {
      unset($data['preview']);
    }
  }

  /**
   * Puts the logo and the main menu inside the topo custom block.
   */
  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    $plugin_id = $variables['elements']['#plugin_id'] ?? '';
    if ($plugin_id === 'system_branding_block') {
      $variables['attributes']['class'][] = 'adtc-branding';
    }

    $block_content = $variables['elements']['content']['#block_content'] ?? NULL;
    if (!$block_content || $block_content->bundle() !== 'topo') {
      return;
    }
    $menu_tree = \Drupal::menuTree();
    $parameters = $menu_tree->getCurrentRouteMenuTreeParameters('main');
    $parameters->setMinDepth(1);
    $tree = $menu_tree->load('main', $parameters);
    $tree = $menu_tree->transform($tree, [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ]);
    $variables['main_menu'] = $menu_tree->build($tree);

    $branding = Block::load('adtc_site_branding');
    if ($branding) {
      $variables['site_branding'] = \Drupal::entityTypeManager()
        ->getViewBuilder('block')
        ->view($branding);
    }
    $variables['#attached']['library'][] = 'adtc/header';
  }

  /**
   * The logo is printed inside the topo block.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    unset($variables['page']['header']['adtc_site_branding']);
  }

}
