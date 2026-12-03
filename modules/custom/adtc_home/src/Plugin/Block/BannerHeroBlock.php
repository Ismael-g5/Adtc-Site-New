<?php

declare(strict_types=1);

namespace Drupal\adtc_home\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * One hero banner built from every Banner hero item in the block library.
 */
#[Block(
  id: 'adtc_banner_hero',
  admin_label: new TranslatableMarkup('Banner hero'),
  category: new TranslatableMarkup('ADTC'),
)]
final class BannerHeroBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('file_url_generator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $storage = $this->entityTypeManager->getStorage('block_content');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'banner_hero')
      ->condition('status', 1)
      ->sort('field_ordem', 'ASC')
      ->sort('id', 'ASC')
      ->execute();

    $slides = [];
    $cache_tags = ['block_content_list:banner_hero'];
    foreach ($storage->loadMultiple($ids) as $block) {
      $cache_tags = Cache::mergeTags($cache_tags, $block->getCacheTags());
      $image = $block->get('field_imagem_slide')->entity;
      if (!$image) {
        continue;
      }
      $primary = $block->get('field_botao_amarelo')->first();
      $secondary = $block->get('field_botao_secundario')->first();
      $slides[] = [
        'image' => $this->fileUrlGenerator->generateString($image->getFileUri()),
        'alt' => (string) $block->get('field_imagem_slide')->alt,
        'kicker' => (string) $block->label(),
        'title' => (string) $block->get('field_titulo_slide')->value,
        'subtitle' => (string) $block->get('field_subtitulo_slide')->value,
        'primary_url' => $primary && !$primary->isEmpty() ? $primary->getUrl()->toString() : '',
        'primary_title' => $primary ? (string) $primary->title : '',
        'secondary_url' => $secondary && !$secondary->isEmpty() ? $secondary->getUrl()->toString() : '',
        'secondary_title' => $secondary ? (string) $secondary->title : '',
      ];
    }

    return [
      '#theme' => 'adtc_banner_hero',
      '#slides' => $slides,
      '#attached' => [
        'library' => ['adtc_home/banner'],
      ],
      '#cache' => [
        'tags' => $cache_tags,
      ],
    ];
  }

}
