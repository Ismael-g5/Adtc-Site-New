<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;

// cspell:ignore oyja

/**
 * Tests for Vite module.
 *
 * @group vite
 */
class ViteModuleNameComponentsDistModeTest extends ViteKernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5_components';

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
