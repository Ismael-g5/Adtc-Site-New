<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for Vite module.
 *
 * @group vite
 */
class ViteDevModeTest extends ViteKernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    self::TEST_EXTENSION,
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Switch do dev mode.
    $this->setSetting('vite', [
      'useDevServer' => TRUE,
    ]);
    $this->clearDiscoveryCache();
    // In dev mode module base path is not used.
    $this->moduleBasePath = '';
  }

  /**
   * Tests a module CSS asset path in development mode.
   */
  public function testModuleCssAssetPathInDevMode(): void {
    $this->assertLibraryJsAssetPath(
      'http://localhost:5173/scss/styles.scss',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests CSS weight handling when assets are converted to JS in dev mode.
   *
   * @dataProvider providerCssWeights
   */
  #[DataProvider('providerCssWeights')]
  public function testCssWeightsInDevMode(string $libraryName, ?int $expectedWeight): void {
    $library = $this->getLibraryDefinition($libraryName);
    $this->assertLibraryJsAssetPath(
      'http://localhost:5173/scss/styles.scss',
      $library,
    );
    $this->assertEmpty($library['css']);
    $this->assertSame('external', $library['js'][0]['type']);
    $this->assertSame('module', $library['js'][0]['attributes']['type']);
    if ($expectedWeight === NULL) {
      $this->assertArrayNotHasKey('weight', $library['js'][0]);
    }
    else {
      $this->assertSame($expectedWeight, $library['js'][0]['weight']);
    }
  }

  /**
   * Provides CSS libraries and their expected JS weights in dev mode.
   *
   * @return array<string, array{string, ?int}>
   *   The library names and expected weights, or NULL for a removed weight.
   */
  public static function providerCssWeights(): array {
    return [
      'positive weight is removed' => ['test_library_css_positive_weight', NULL],
      'zero weight is preserved' => ['test_library_css_zero_weight', 0],
      'negative weight is preserved' => ['test_library_css_negative_weight', -5],
    ];
  }

  /**
   * Tests a module JavaScript asset path in development mode.
   */
  public function testModuleJsAssetPathInDevMode(): void {
    $this->assertLibraryJsAssetPath(
      'http://localhost:5173/js/script.js',
      $this->getLibraryDefinition('test_library'),
      assetIndex: 1,
    );
  }

  /**
   * Tests a component CSS asset path in development mode.
   */
  public function testComponentCssAssetPathInDevMode(): void {
    $this->assertLibraryJsAssetPath(
      'http://localhost:5173/components/button/button.css',
      $this->getComponentLibraryDefinition('button'),
    );
  }

  /**
   * Tests a component JavaScript asset path in development mode.
   */
  public function testComponentJsAssetPathInDevMode(): void {
    $this->assertLibraryJsAssetPath(
      'http://localhost:5173/components/button/button.js',
      $this->getComponentLibraryDefinition('button'),
      assetIndex: 1,
    );
  }

}
