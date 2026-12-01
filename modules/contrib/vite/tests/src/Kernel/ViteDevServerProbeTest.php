<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use Drupal\vite\AssetLibrary;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests Vite dev server auto-detection.
 *
 * @group vite
 */
#[RunTestsInSeparateProcesses]
class ViteDevServerProbeTest extends ViteKernelTestBase {

  /**
   * Tests that a successful Vite client response enables dev mode.
   */
  public function testViteClientResponseEnablesDevMode(): void {
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
      ->method('request')
      ->with(
        'GET',
        'http://localhost:5173/custom/base/@vite/client',
        [
          'http_errors' => FALSE,
          'timeout' => 1.5,
        ],
      )
      ->willReturn(new Response(200));

    self::assertTrue(
      $this->createAssetLibrary($httpClient)->shouldUseDevServer()
    );
  }

  /**
   * Tests that the probe URL takes precedence over the dev server URL.
   */
  public function testConfiguredProbeUrlTakesPrecedence(): void {
    $this->setSetting('vite', [
      'devServerUrl' => 'https://vite.ddev.site:5173',
      'devServerProbeUrl' => 'http://localhost:5173',
    ]);
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
      ->method('request')
      ->with('GET', 'http://localhost:5173/@vite/client')
      ->willReturn(new Response(200));

    self::assertTrue(
      $this->createAssetLibrary($httpClient, devServerUrl: NULL)->shouldUseDevServer()
    );
  }

  /**
   * Tests that a 404 from the Vite client endpoint disables dev mode.
   */
  public function testMissingViteClientDisablesDevMode(): void {
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->method('request')
      ->willReturn(new Response(404));

    self::assertFalse(
      $this->createAssetLibrary($httpClient)->shouldUseDevServer()
    );
  }

  /**
   * Tests that a connection failure disables dev mode.
   */
  public function testConnectionFailureDisablesDevMode(): void {
    $request = new Request(
      'GET',
      'http://localhost:5173/custom/base/@vite/client',
    );
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->method('request')
      ->willThrowException(new ConnectException('Connection refused.', $request));

    self::assertFalse(
      $this->createAssetLibrary($httpClient)->shouldUseDevServer()
    );
  }

  /**
   * Creates an asset library with automatic dev server detection.
   */
  private function createAssetLibrary(ClientInterface $httpClient, ?string $devServerUrl = 'http://localhost:5173/custom/base/'): AssetLibrary {
    $appRoot = $this->container->getParameter('app.root');
    if (!is_string($appRoot)) {
      throw new \RuntimeException('The app root container parameter must be a string.');
    }

    $library = [
      'vite' => [
        'useDevServer' => 'auto',
      ],
    ];
    if ($devServerUrl !== NULL) {
      $library['vite']['devServerUrl'] = $devServerUrl;
    }

    return new AssetLibrary(
      libraryId: 'test_library',
      library: $library,
      extension: 'vite',
      logger: $this->container->get('logger.factory')->get('vite'),
      themes: $this->container->get('extension.list.theme'),
      modules: $this->container->get('extension.list.module'),
      httpClient: $httpClient,
      stringTranslation: $this->container->get('string_translation'),
      appRoot: $appRoot,
    );
  }

}
