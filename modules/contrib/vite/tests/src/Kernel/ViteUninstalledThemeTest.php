<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests Vite library processing for an uninstalled theme.
 *
 * @group vite
 */
#[RunTestsInSeparateProcesses]
class ViteUninstalledThemeTest extends ViteKernelTestBase {

  protected const TEST_THEME = 'test_theme_vite_uninstalled';

  /**
   * Tests that libraries from uninstalled themes are ignored.
   */
  public function testUninstalledThemeLibraryIsIgnored(): void {
    $themeList = \Drupal::service('extension.list.theme');
    self::assertTrue($themeList->exists(self::TEST_THEME));
    self::assertArrayNotHasKey(self::TEST_THEME, $themeList->getAllInstalledInfo());

    $libraries = [
      'test_library' => [
        'js' => [
          'js/script.js' => [],
        ],
      ],
    ];
    $expected = $libraries;

    \Drupal::service('vite.vite')->processLibraries($libraries, self::TEST_THEME);

    self::assertSame($expected, $libraries);
  }

}
