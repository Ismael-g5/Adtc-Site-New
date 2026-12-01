<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use Drupal\vite\Vite;

// cspell:ignore dtum

/**
 * Tests for Vite module.
 *
 * @group vite
 */
class ViteOutsideModuleTest extends ViteKernelTestBase {

  protected const TEST_EXTENSION = 'test_module_vite5_outside_module_root';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    self::TEST_EXTENSION,
  ];

  /**
   * Tests a module CSS asset path outside the module directory.
   */
  public function testModuleCssAssetPath(): void {
    $this->assertLibraryCssAssetPath(
      '/../dist/assets/styles-cUFdXfqL.css',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests a module JavaScript asset path outside the module directory.
   */
  public function testModuleJsAssetPath(): void {
    $this->assertLibraryJsAssetPath(
      '/../dist/assets/script-N0e6cqTp.js',
      $this->getLibraryDefinition('test_library'),
    );
  }

  /**
   * Tests a component CSS asset path outside the module directory.
   */
  public function testComponentCssAssetPath(): void {
    $this->assertLibraryCssAssetPath(
      '/dist/assets/button-Dtum58Th.css',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
      viteRoot: Vite::getAbsolutePath($this->moduleBasePath . '/..'),
    );
  }

  /**
   * Tests a component JavaScript asset path outside the module directory.
   */
  public function testComponentJsAssetPath(): void {
    $this->assertLibraryJsAssetPath(
      '/dist/assets/button-FEBBvLX1.js',
      $this->getComponentLibraryDefinition('button'),
      isSDC: TRUE,
      viteRoot: Vite::getAbsolutePath($this->moduleBasePath . '/..'),
    );
  }

}
