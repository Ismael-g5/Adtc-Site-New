<?php

namespace Drupal\Tests\vite\Kernel;

use Drupal\Tests\vite\ViteKernelTestBase;
use Drupal\vite\Vite;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/**
 * Tests caching automatic dev server probe results.
 *
 * @group vite
 */
#[RunTestsInSeparateProcesses]
class ViteDevServerProbeCacheTest extends ViteKernelTestBase {

  /**
   * Tests that libraries with the same probe configuration share a result.
   */
  public function testSharedProbeConfigurationIsProbedOnce(): void {
    $devServerUrl = 'http://vite.example:5173';
    $probeUrl = $devServerUrl . '/@vite/client';
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->once())
      ->method('request')
      ->with('GET', $probeUrl, [
        'http_errors' => FALSE,
        'timeout' => 1.5,
      ])
      ->willReturn(new Response(200));

    $libraries = [
      'first' => $this->getLibraryDefinitionForProbe($devServerUrl, 'js/script.js'),
      'second' => $this->getLibraryDefinitionForProbe($devServerUrl, 'js/import.mjs'),
    ];

    $this->getVite($httpClient)->processLibraries($libraries, self::TEST_EXTENSION);

    self::assertArrayHasKey($devServerUrl . '/js/script.js', $libraries['first']['js']);
    self::assertArrayHasKey($devServerUrl . '/js/import.mjs', $libraries['second']['js']);
  }

  /**
   * Tests that distinct probe configurations are probed independently.
   */
  public function testDistinctProbeConfigurationsAreProbedIndependently(): void {
    $firstDevServerUrl = 'http://first-vite.example:5173';
    $secondDevServerUrl = 'http://second-vite.example:5173';
    $firstProbeUrl = $firstDevServerUrl . '/@vite/client';
    $secondProbeUrl = $secondDevServerUrl . '/@vite/client';
    $probedUrls = [];
    $httpClient = $this->createMock(ClientInterface::class);
    $httpClient->expects($this->exactly(2))
      ->method('request')
      ->willReturnCallback(
        static function (string $method, string|UriInterface $uri, array $options) use (&$probedUrls, $firstProbeUrl): ResponseInterface {
          $probedUrls[] = (string) $uri;
          return new Response((string) $uri === $firstProbeUrl ? 500 : 200);
        }
      );

    $libraries = [
      'first' => $this->getLibraryDefinitionForProbe($firstDevServerUrl, 'js/script.js'),
      'dependency' => [
        'vite' => FALSE,
        'js' => [
          'js/dependency.js' => [],
        ],
      ],
      'second' => [
        'vite' => [
          'devServerUrl' => $secondDevServerUrl,
          'devDependencies' => [
            self::TEST_EXTENSION . '/dependency',
          ],
        ],
        'js' => [
          'js/import.mjs' => [],
        ],
        'dependencies' => [],
      ],
    ];

    $this->getVite($httpClient)->processLibraries($libraries, self::TEST_EXTENSION);

    self::assertSame([$firstProbeUrl, $secondProbeUrl], $probedUrls);
    self::assertSame(
      $secondDevServerUrl,
      $libraries['dependency']['js']['js/dependency.js']['attributes']['data-vite-dev-server'],
    );
  }

  /**
   * Returns a library definition with an automatic dev server probe.
   *
   * @return array<mixed>
   *   The library definition.
   */
  private function getLibraryDefinitionForProbe(string $devServerUrl, string $assetPath): array {
    return [
      'vite' => [
        'devServerUrl' => $devServerUrl,
      ],
      'js' => [
        $assetPath => [],
      ],
    ];
  }

  /**
   * Returns a Vite service using the provided HTTP client.
   */
  private function getVite(ClientInterface $httpClient): Vite {
    /** @var \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory */
    $loggerFactory = $this->container->get('logger.factory');
    /** @var \Drupal\Core\Extension\ThemeExtensionList $themes */
    $themes = $this->container->get('extension.list.theme');
    /** @var \Drupal\Core\Extension\ModuleExtensionList $modules */
    $modules = $this->container->get('extension.list.module');
    /** @var \Drupal\Core\Asset\LibraryDiscoveryInterface $libraryDiscovery */
    $libraryDiscovery = $this->container->get('library.discovery');
    /** @var \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation */
    $stringTranslation = $this->container->get('string_translation');
    $appRoot = $this->container->getParameter('app.root');
    self::assertIsString($appRoot);

    return new Vite(
      $loggerFactory,
      $themes,
      $modules,
      $libraryDiscovery,
      $httpClient,
      $stringTranslation,
      $appRoot,
    );
  }

}
