<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;

// cspell:ignore oyja
/**
 * Tests for Vite module.
 *
 * @group vite
 */
class ViteDistModeTest extends ViteKernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    self::TEST_EXTENSION,
  ];

  /**
   * Tests a module CSS asset path in distribution mode.
   */
  public function testModuleCssAssetPathInDistMode(): void {
    $this->assertLibraryCssAssetPath(
      '/dist/assets/styles-Ke2QOyja.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests that CSS weights are preserved in distribution mode.
   *
   * @dataProvider providerCssWeights
   */
  #[DataProvider('providerCssWeights')]
  public function testCssWeightsInDistMode(string $libraryName, int $weight): void {
    $library = $this->getLibraryDefinition($libraryName);
    $this->assertLibraryCssAssetPath(
      '/dist/assets/styles-Ke2QOyja.css',
      $library,
    );
    $this->assertEmpty($library['js']);
    $this->assertSame(CSS_THEME + $weight, $library['css'][0]['weight']);
  }

  /**
   * Provides CSS libraries and their weights in distribution mode.
   *
   * @return array<string, array{string, int}>
   *   The library names and weights before the CSS category weight is added.
   */
  public static function providerCssWeights(): array {
    return [
      'positive weight is preserved' => ['test_library_css_positive_weight', 5],
      'zero weight is preserved' => ['test_library_css_zero_weight', 0],
      'negative weight is preserved' => ['test_library_css_negative_weight', -5],
    ];
  }

  /**
   * Tests a module JavaScript asset path in distribution mode.
   */
  public function testModuleJsAssetPathInDistMode(): void {
    $this->assertLibraryJsAssetPath(
      '/dist/assets/script-N0e6cqTp.js',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests a component CSS asset path in distribution mode.
   */
  public function testComponentCssAssetPathInDistMode(): void {
    $this->assertLibraryCssAssetPath(
      '/dist/assets/button-D8pfZ1QP.css',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
    );
  }

  /**
   * Tests a component JavaScript asset path in distribution mode.
   */
  public function testComponentJsAssetPathInDistMode(): void {
    $this->assertLibraryJsAssetPath(
      '/dist/assets/button-FEBBvLX1.js',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
    );
  }

}
