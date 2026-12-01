<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;

// cspell:ignore dtum

/**
 * Tests for Vite module.
 *
 * @group vite
 */
class ViteAlternateManifestPathTest extends ViteKernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5_flat_manifest';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    self::TEST_EXTENSION,
  ];

  /**
   * Tests the module CSS asset path with an alternate manifest path.
   */
  public function testModuleCssAssetPathInAlternateModulePath(): void {
    $this->assertLibraryCssAssetPath(
      '/dist/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests the module JavaScript asset path with an alternate manifest path.
   */
  public function testModuleJsAssetPathInAlternateModulePath(): void {
    $this->assertLibraryJsAssetPath(
      '/dist/script-N0e6cqTp.js',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests the component CSS asset path with an alternate manifest path.
   */
  public function testComponentCssAssetPathInAlternateModulePath(): void {
    $this->assertLibraryCssAssetPath(
      '/dist/button-Dtum58Th.css',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
    );
  }

  /**
   * Tests the component JavaScript asset path with an alternate manifest path.
   */
  public function testComponentJsAssetPathInAlternateModulePath(): void {
    $this->assertLibraryJsAssetPath(
      '/dist/button-FEBBvLX1.js',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
    );
  }

  /**
   * Tests that the legacy manifest path is supported.
   */
  public function testLegacyManifestPathIsSupported(): void {
    $this->setViteSettings([
      'overrides' => [
        self::TEST_EXTENSION => [
          // Override the extension's manifestPath to exercise the legacy
          // manifest setting in isolation.
          'manifestPath' => FALSE,
          'manifest' => 'dist/manifest.json',
        ],
      ],
    ]);
    $this->assertLibraryCssAssetPath(
      '/dist/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests that the legacy .vite manifest path is supported.
   */
  public function testLegacyDotViteManifestPathIsSupported(): void {
    $this->setViteSettings([
      'overrides' => [
        self::TEST_EXTENSION => [
          'manifestPath' => FALSE,
          'manifest' => 'dist/.vite/manifest.json',
        ],
      ],
    ]);
    $this->assertLibraryCssAssetPath(
      '/dist/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests a custom dist directory with a nested manifest path.
   */
  public function testCustomDistDirWithNestedManifestPathIsSupported(): void {
    $this->setViteSettings([
      'overrides' => [
        self::TEST_EXTENSION => [
          'distDir' => 'build',
          'manifestPath' => 'manifests/manifest.json',
        ],
      ],
    ]);
    $this->assertLibraryCssAssetPath(
      '/build/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests a nested legacy manifest path with an explicit dist directory.
   */
  public function testNestedLegacyManifestPathWithDistDirIsSupported(): void {
    $this->setViteSettings([
      'overrides' => [
        self::TEST_EXTENSION => [
          'distDir' => 'build',
          'manifestPath' => FALSE,
          'manifest' => 'build/manifests/manifest.json',
        ],
      ],
    ]);
    $this->assertLibraryCssAssetPath(
      '/build/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests that manifestPath takes precedence over the legacy setting.
   */
  public function testManifestPathTakesPrecedenceOverLegacyManifest(): void {
    $this->setViteSettings([
      'overrides' => [
        self::TEST_EXTENSION => [
          'manifestPath' => 'manifest.json',
          'manifest' => 'does-not-exist.json',
        ],
      ],
    ]);
    $this->assertLibraryCssAssetPath(
      '/dist/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Replaces Vite settings and clears cached library definitions.
   *
   * @param array<mixed> $viteSettings
   *   The Vite settings.
   */
  private function setViteSettings(array $viteSettings): void {
    $this->setSetting('vite', $viteSettings);
    $this->clearDiscoveryCache();
  }

}
