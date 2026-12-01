<?php

declare(strict_types=1);

namespace Drupal\vite;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Extension\Exception\UnknownExtensionException;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\vite\Exception\ManifestCouldNotBeLoadedException;
use Drupal\vite\Exception\ManifestNotFoundException;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Drupal library vite config.
 */
class AssetLibrary {

  use StringTranslationTrait;

  const DEFAULT_VITE_DEV_SERVER_URL = 'http://localhost:5173';

  /**
   * Default manifest path relative to the vite dist directory.
   */
  const DEFAULT_MANIFEST_PATH = '.vite/manifest.json';

  /**
   * Legacy default manifest path.
   *
   * @deprecated in vite:1.5.2 and is removed from vite:2.0.0. Use
   *   self::DEFAULT_MANIFEST_PATH instead.
   * @see https://www.drupal.org/project/vite/issues/3552017
   */
  const MANIFEST_PATH = self::DEFAULT_MANIFEST_PATH;

  const DEFAULT_DIST_PATH = 'dist';

  /**
   * Whether the legacy manifest setting warning has been logged.
   */
  private bool $legacyManifestWarningShown = FALSE;

  /**
   * Constructs AssetLibrary object.
   *
   * @phpstan-param array<mixed> $library
   *   The Drupal asset library definition.
   */
  public function __construct(
    protected string $libraryId,
    protected array $library,
    protected string $extension,
    protected LoggerInterface $logger,
    protected ThemeExtensionList $themes,
    protected ModuleExtensionList $modules,
    protected ClientInterface $httpClient,
    TranslationInterface $stringTranslation,
    protected string $appRoot,
    protected bool $isSdc = FALSE,
  ) {
    $this->stringTranslation = $stringTranslation;
  }

  /**
   * Returns drupal asset library definition.
   *
   * @return array<mixed>
   *   The Drupal asset library definition.
   */
  public function getDefinition(): array {
    return $this->library;
  }

  /**
   * Returns vite manifest.
   */
  public function getViteManifest(): ?Manifest {

    // Skip loading manifest for internal dev mode only libraries.
    if ($this->extension === 'vite') {
      return NULL;
    }

    $manifestPath = $this->getManifestPath();

    try {
      return new Manifest($manifestPath);
    }
    catch (ManifestNotFoundException | ManifestCouldNotBeLoadedException $e) {
      $args = [
        '@extension' => $this->extension,
        '@library' => $this->libraryId,
        '@path_to_manifest' => $this->getManifestPath(),
      ];
      $this->logger->error("Could not load vite manifest for the library `@extension/@library` (@path_to_manifest). Perhaps you forgot to build frontend assets, try running `vite build` in the `@extension` theme/module. Also ensure that Vite outputs its manifest to `dist/.vite/manifest.json`, or configure `distDir` and `manifestPath` to match Vite's `build.outDir` and `build.manifest` options.", $args);
    }
    return NULL;
  }

  /**
   * Returns base url used in rewriting library for dist.
   */
  public function getBaseUrl(): ?string {
    return $this->resolveViteSetting('baseUrl');
  }

  /**
   * Returns absolute vite manifest path.
   */
  public function getManifestPath(): string {
    $manifestPath = $this->getConfiguredManifestPath('manifestPath');
    $legacyManifestPath = $this->getConfiguredManifestPath('manifest');

    if ($manifestPath !== NULL) {
      if ($legacyManifestPath !== NULL) {
        $this->warnAboutLegacyManifestSetting();
      }
      return Vite::getAbsolutePath($this->getDistDir() . '/' . ltrim($manifestPath, '/'));
    }

    if ($legacyManifestPath !== NULL) {
      $this->warnAboutLegacyManifestSetting();
      return Vite::getAbsolutePath($this->getViteRoot() . '/' . ltrim($legacyManifestPath, '/'));
    }

    return Vite::getAbsolutePath($this->getDistDir() . '/' . self::DEFAULT_MANIFEST_PATH);
  }

  /**
   * Returns library extension (module/theme) base path.
   */
  public function getExtensionBasePath(): string {
    if ($this->themes->exists($this->extension)) {
      return $this->themes->getPath($this->extension);
    }
    elseif ($this->modules->exists($this->extension)) {
      return $this->modules->getPath($this->extension);
    }
    throw new \Exception('Could not find library extension (module/theme) base path.');
  }

  /**
   * Checks if library should be managed by vite.
   */
  public function shouldBeManagedByVite(): bool {
    $libraryTypeSpecificSetting = $this->isSdc() ? 'enableInAllComponents' : 'enableInAllLibraries';

    $enabled = FALSE;

    // Check global defaults for all libraries.
    $globalDefault = $this->getDefaultFromSettings('enabled');
    if (is_bool($globalDefault)) {
      $enabled = $globalDefault;
    }

    // Check global defaults for library type.
    $globalDefaultForLibraryType = $this->getDefaultFromSettings($libraryTypeSpecificSetting);
    if (is_bool($globalDefaultForLibraryType)) {
      $enabled = $globalDefaultForLibraryType;
    }

    // Check extension defaults for all libraries.
    $extensionDefault = $this->getViteSettingFromExtensionDefinition('enabled');
    if (is_bool($extensionDefault)) {
      $enabled = $extensionDefault;
    }

    // Check extension defaults for library type.
    $extensionDefaultForLibraryType = $this->getViteSettingFromExtensionDefinition($libraryTypeSpecificSetting);
    if (is_bool($extensionDefaultForLibraryType)) {
      $enabled = $extensionDefaultForLibraryType;
    }

    // Check library specific settings.
    $enabledInLibraryDefinition = $this->getViteSettingFromLibraryConfig('enabled');
    if (is_bool($enabledInLibraryDefinition)) {
      $enabled = $enabledInLibraryDefinition;
    }

    // Check overrides.
    $override = $this->getOverrideFromSettings('enabled');
    if (is_bool($override)) {
      $enabled = $override;
    }

    return $enabled;
  }

  /**
   * Returns vite setting from extension definition.
   */
  private function getViteSettingFromExtensionDefinition(string $setting): mixed {
    // Get extension definition.
    $extensionDefinition = [];
    try {
      if ($this->modules->exists($this->extension)) {
        $extensionDefinition = $this->modules->getExtensionInfo($this->extension);
      }
      elseif ($this->themes->exists($this->extension)) {
        $extensionDefinition = $this->themes->getExtensionInfo($this->extension);
      }
    }
    catch (UnknownExtensionException) {
      return NULL;
    }

    // Check if extension definition has vite settings.
    if (!isset($extensionDefinition['vite'])) {
      return NULL;
    }
    // Special case for handling `vite: true/false`.
    if ($setting === 'enabled' && is_bool($extensionDefinition['vite'])) {
      return $extensionDefinition['vite'];
    }
    // Check if setting is present in extension definition.
    if (!is_array($extensionDefinition['vite']) || !isset($extensionDefinition['vite'][$setting])) {
      return NULL;
    }

    // Return setting value.
    return $extensionDefinition['vite'][$setting];
  }

  /**
   * Returns dev dependencies.
   *
   * @return array<mixed>
   *   The development dependencies.
   */
  public function getDevDependencies(): array {
    return $this->library['vite']['devDependencies'] ?? [];
  }

  /**
   * Determines if vite dev server or dist build should serve library assets.
   */
  public function shouldUseDevServer(): bool {
    $useDevServer = $this->resolveViteSetting('useDevServer');
    if ($useDevServer === NULL || $useDevServer === 'auto') {
      try {
        $response = $this->httpClient->request(
          'GET',
          $this->getDevServerProbeUrl(),
          [
            'http_errors' => FALSE,
            'timeout' => 1.5,
          ],
        );
        return $response->getStatusCode() === 200;
      }
      catch (\Exception) {
        return FALSE;
      }
    }
    if (is_bool($useDevServer)) {
      return $useDevServer;
    }
    return FALSE;
  }

  /**
   * Returns a cache key for the automatic dev server probe.
   *
   * A NULL value means that the dev server mode is explicitly configured and
   * no probe is performed.
   */
  public function getDevServerProbeCacheKey(): ?string {
    $useDevServer = $this->resolveViteSetting('useDevServer');
    if ($useDevServer === NULL || $useDevServer === 'auto') {
      return $this->getDevServerProbeUrl();
    }
    return NULL;
  }

  /**
   * Returns the URL used to probe the Vite dev server.
   */
  private function getDevServerProbeUrl(): string {
    $probeUrl = $this->resolveViteSetting('devServerProbeUrl');
    if (is_string($probeUrl) && UrlHelper::isValid($probeUrl)) {
      return rtrim($probeUrl, '/') . '/@vite/client';
    }
    return rtrim($this->getDevServerBaseUrl(), '/') . '/@vite/client';
  }

  /**
   * Returns base url of vite dev server for the library.
   */
  public function getDevServerBaseUrl(): string {
    // Get configured value.
    $devServerUrl = $this->resolveViteSetting('devServerUrl');
    // Or fallback to hardcoded value.
    if (!is_string($devServerUrl) || !UrlHelper::isValid($devServerUrl)) {
      $devServerUrl = self::DEFAULT_VITE_DEV_SERVER_URL;
    }
    return $devServerUrl;
  }

  /**
   * Returns library extension (theme/module) id.
   */
  public function getExtension(): string {
    return $this->extension;
  }

  /**
   * Get vite setting defaults from site settings.
   */
  private function getDefaultFromSettings(string $setting): mixed {
    $settings = $this->getViteSettings();
    $value = NULL;

    // Global defaults.
    if (isset($settings[$setting])) {
      $value = $settings[$setting];
    }

    return $value;
  }

  /**
   * Get vite setting override from site settings.
   */
  private function getOverrideFromSettings(string $setting): mixed {
    $settings = $this->getViteSettings();
    $value = NULL;

    // Extension specific overrides.
    if (isset($settings['overrides'][$this->extension][$setting])) {
      $value = $settings['overrides'][$this->extension][$setting];
    }

    // Library specific overrides.
    if (isset($settings['overrides'][$this->extension . '/' . $this->libraryId][$setting])) {
      $value = $settings['overrides'][$this->extension . '/' . $this->libraryId][$setting];
    }

    return $value;
  }

  /**
   * Get vite settings from site settings.
   *
   * @return array<mixed>
   *   The Vite settings.
   */
  private function getViteSettings(): array {
    $settings = Settings::get('vite', []);
    if (!is_array($settings)) {
      return [];
    }

    return $settings;
  }

  /**
   * Resolve vite settings from defaults, library config and overrides.
   */
  private function resolveViteSetting(string $setting): mixed {
    // Global defaults.
    $value = $this->getDefaultFromSettings($setting);

    // Extension definition overrides.
    $extensionOverride = $this->getViteSettingFromExtensionDefinition($setting);
    if (!is_null($extensionOverride)) {
      $value = $extensionOverride;
    }

    // Library definition overrides.
    $libraryOverride = $this->getViteSettingFromLibraryConfig($setting);
    if (!is_null($libraryOverride)) {
      $value = $libraryOverride;
    }

    // Overrides.
    $override = $this->getOverrideFromSettings($setting);
    if (!is_null($override)) {
      $value = $override;
    }

    return $value;
  }

  /**
   * Returns a configured manifest path or NULL.
   */
  private function getConfiguredManifestPath(string $setting): ?string {
    $path = $this->resolveViteSetting($setting);
    if (!is_string($path) || trim($path) === '') {
      return NULL;
    }
    return $path;
  }

  /**
   * Logs a deprecation warning for the legacy manifest setting.
   */
  private function warnAboutLegacyManifestSetting(): void {
    if ($this->legacyManifestWarningShown) {
      return;
    }

    $args = ['@library' => $this->extension . '/' . $this->libraryId];
    $this->logger->warning("Vite module 'manifest' config option is deprecated. Use 'distDir' and 'manifestPath' instead. (@library)", $args);
    $this->legacyManifestWarningShown = TRUE;
  }

  /**
   * Returns vite library config for the library or NULL.
   */
  private function getViteSettingFromLibraryConfig(string $setting): mixed {
    // Check if library has vite settings.
    if (!isset($this->library['vite'])) {
      return NULL;
    }
    // Special case for handling `vite: true/false`.
    if ($setting === 'enabled' && is_bool($this->library['vite'])) {
      return $this->library['vite'];
    }
    // Check if setting is present in library config.
    if (!is_array($this->library['vite']) || !isset($this->library['vite'][$setting])) {
      return NULL;
    }
    // Return setting value.
    return $this->library['vite'][$setting];
  }

  /**
   * Checks if library is SDC component library.
   */
  public function isSdc(): bool {
    return $this->isSdc;
  }

  /**
   * Get vite root path.
   */
  public function getViteRoot(): string {
    // Get configured value.
    $viteRoot = $this->resolveViteSetting('viteRoot');
    // Fallback to extension root.
    if (!is_string($viteRoot)) {
      $viteRoot = '.';
    }

    // Resolve vite root path relative to the app root.
    if ($viteRoot === '.') {
      $viteRootPath = $this->getExtensionBasePath();
    }
    elseif (str_starts_with($viteRoot, '/')) {
      $viteRootPath = $viteRoot;
    }
    else {
      $viteRootPath = $this->getExtensionBasePath() . '/' . $viteRoot;
    }

    $viteRootPath = ltrim($viteRootPath, '/');
    return Vite::getAbsolutePath($this->appRoot . '/' . $viteRootPath);
  }

  /**
   * Get absolute vite dist directory path.
   */
  public function getDistDir(): string {
    $distDirPath = $this->resolveViteSetting('distDir');

    // If dist path is not explicitly set, try to resolve it based on the
    // deprecated manifest path setting.
    $manifestPath = $this->getConfiguredManifestPath('manifest');
    $hasManifestPath = $this->getConfiguredManifestPath('manifestPath') !== NULL;
    if (is_null($distDirPath) && !$hasManifestPath && $manifestPath !== NULL) {
      $this->warnAboutLegacyManifestSetting();
      $realManifestPath = Vite::getAbsolutePath(
        $this->getViteRoot() . '/' . ltrim($manifestPath, '/')
      );
      $manifestDir = dirname($realManifestPath);
      if (basename($manifestDir) === '.vite') {
        $manifestDir = dirname($manifestDir);
      }
      return Vite::getAbsolutePath($manifestDir);
    }

    // Fallback to default dist path.
    $distDirPath = $distDirPath ?? self::DEFAULT_DIST_PATH;
    // Normalize dist path.
    $distDirPath = trim($distDirPath, '/');

    return Vite::getAbsolutePath($this->getViteRoot() . '/' . $distDirPath);
  }

}
