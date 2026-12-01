<?php

namespace Drupal\Tests\vite;

use Drupal\Core\Asset\LibraryDiscoveryInterface;
use Drupal\Core\Cache\CacheCollectorInterface;
use Drupal\KernelTests\KernelTestBase;

/**
 * Vite kernel test base.
 *
 * @group vite
 */
abstract class ViteKernelTestBase extends KernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5';

  /**
   * The library discovery service.
   */
  protected LibraryDiscoveryInterface $libraryDiscovery;

  /**
   * The test module base path.
   */
  protected string $moduleBasePath = '';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'vite',
    self::TEST_EXTENSION,
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->libraryDiscovery = \Drupal::service('library.discovery');
    $this->moduleBasePath = \Drupal::service('module_handler')->getModule(static::TEST_EXTENSION)->getPath();
  }

  /**
   * Gets a library definition from the test extension.
   *
   * @return array<mixed>
   *   The discovered library definition.
   */
  protected function getLibraryDefinition(string $library): array {
    $definition = $this->libraryDiscovery->getLibraryByName(static::TEST_EXTENSION, $library);
    if ($definition === FALSE) {
      throw new \RuntimeException("Could not discover library: $library");
    }
    return $definition;
  }

  /**
   * Gets a component library definition from the test extension.
   *
   * @return array<mixed>
   *   The discovered component library definition.
   */
  protected function getComponentLibraryDefinition(string $component): array {
    $definition = $this->libraryDiscovery->getLibraryByName('core', 'components.' . static::TEST_EXTENSION . '--' . $component);
    if ($definition === FALSE) {
      throw new \RuntimeException("Could not discover component library: $component");
    }
    return $definition;
  }

  /**
   * Asserts the path of an asset in a library definition.
   *
   * @phpstan-param array<mixed> $library
   *   The library definition.
   */
  protected function assertLibraryAssetPath(
    string $expectedPath,
    array $library,
    string $assetType,
    int $assetIndex = 0,
    bool $isSDC = FALSE,
    ?string $viteRoot = NULL,
  ): void {
    static::assertArrayHasKey($assetType, $library);
    static::assertArrayHasKey($assetIndex, $library[$assetType]);
    static::assertArrayHasKey('data', $library[$assetType][$assetIndex]);
    $base_path = $viteRoot ? trim($viteRoot, '/') : $this->moduleBasePath;
    $prefix = $isSDC ? 'core/../' . $base_path : $base_path;

    static::assertEquals($prefix . $expectedPath, $library[$assetType][$assetIndex]['data']);
  }

  /**
   * Asserts the path of a CSS asset in a library definition.
   *
   * @phpstan-param array<mixed> $library
   *   The library definition.
   */
  protected function assertLibraryCssAssetPath(
    string $expectedPath,
    array $library,
    int $assetIndex = 0,
    bool $isSDC = FALSE,
    ?string $viteRoot = NULL,
  ): void {
    $this->assertLibraryAssetPath($expectedPath, $library, 'css', $assetIndex, $isSDC, $viteRoot);
  }

  /**
   * Asserts the path of a JavaScript asset in a library definition.
   *
   * @phpstan-param array<mixed> $library
   *   The library definition.
   */
  protected function assertLibraryJsAssetPath(
    string $expectedPath,
    array $library,
    int $assetIndex = 0,
    bool $isSDC = FALSE,
    ?string $viteRoot = NULL,
  ): void {
    $this->assertLibraryAssetPath($expectedPath, $library, 'js', $assetIndex, $isSDC, $viteRoot);
  }

  /**
   * Clears the library discovery cache.
   */
  protected function clearDiscoveryCache(): void {
    if ($this->libraryDiscovery instanceof CacheCollectorInterface) {
      $this->libraryDiscovery->clear();
      return;
    }
    // Fallback for Drupal <11.1 (https://www.drupal.org/node/3462970).
    // @phpstan-ignore method.deprecated
    $this->libraryDiscovery->clearCachedDefinitions();
  }

}
