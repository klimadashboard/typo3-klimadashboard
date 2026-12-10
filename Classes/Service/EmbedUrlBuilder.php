<?php

declare(strict_types=1);

namespace Klimadashboard\Typo3\Service;

use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Builds the Klimadashboard embed URL for a "Klimadashboard chart" content element.
 *
 * Contract (klimadashboard-core): /embed/<chartId>?auto=true&region=&lang=&skin=&notitle=&showtext=&<chart options>
 *
 * The selected value is either a chart id, which becomes /embed/<chartId>, or a route that
 * starts with a slash, which is used as it is. A route may carry its own query string
 * ("/embed/maps/bundesland?zoom=6"); those parameters are defaults the element can override.
 */
class EmbedUrlBuilder implements SingletonInterface
{
    /** Parameters set by the extension itself; chart options may not override them */
    public const RESERVED_PARAMETERS = ['auto', 'region', 'lang', 'skin', 'showtext', 'bgcolor', 'notitle', 'view'];

    /** @var Settings */
    private $settings;

    public function __construct(?Settings $settings = null)
    {
        $this->settings = $settings ?? GeneralUtility::makeInstance(Settings::class);
    }

    /**
     * @param array<string, mixed> $row tt_content record
     * @param string $pageLanguage two-letter code of the current page language, used when the element follows the page
     */
    public function build(array $row, string $pageLanguage): string
    {
        $route = self::resolveRoute((string)($row['tx_klimadashboard_chart'] ?? ''));
        if ($route === '') {
            return '';
        }
        $path = $route;
        $defaults = [];
        $questionMark = strpos($route, '?');
        if ($questionMark !== false) {
            $path = substr($route, 0, $questionMark);
            $defaults = self::parseOptions(substr($route, $questionMark + 1));
        }

        // The route's own parameters are defaults; everything below may overwrite them
        $parameters = $defaults;
        if ((int)($row['tx_klimadashboard_height'] ?? 0) === 0) {
            $parameters['auto'] = 'true';
        }
        $region = $this->getRegion($row);
        if ($region !== '') {
            $parameters['region'] = $region;
        }
        $parameters['lang'] = $this->getLanguage($row, $pageLanguage);
        $skin = (string)($row['tx_klimadashboard_skin'] ?? '');
        if ($skin !== '' && preg_match('/^[a-z0-9-]+$/', $skin)) {
            $parameters['skin'] = $skin;
        }
        if (!empty($row['tx_klimadashboard_hidetitle'])) {
            $parameters['notitle'] = 'true';
        }
        if (!empty($row['tx_klimadashboard_hidetext'])) {
            $parameters['showtext'] = 'false';
        }
        foreach (self::parseOptions((string)($row['tx_klimadashboard_options'] ?? '')) as $key => $value) {
            if (!in_array($key, self::RESERVED_PARAMETERS, true)) {
                $parameters[$key] = $value;
            }
        }

        return $this->settings->getBaseUrl($this->getSite($row)) . $path
            . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The path of an embed, from a chart id or from a route defined in Directus.
     *
     * @return string path, optionally with a query string, or '' if the value is not usable
     */
    public static function resolveRoute(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if ($value[0] !== '/') {
            return preg_match('/^[0-9a-zA-Z-]+$/', $value) ? '/embed/' . rawurlencode($value) : '';
        }
        return self::normalizeRoute($value);
    }

    /**
     * Validates a route from Directus: an absolute path on the Klimadashboard site, optionally
     * with a query string. Everything else (host, scheme, "..", stray characters) is rejected,
     * so a route can never point the iframe somewhere else.
     */
    public static function normalizeRoute(string $route): string
    {
        $route = trim($route);
        // "//host/path" would be a protocol-relative URL, not a path
        if ($route === '' || $route[0] !== '/' || strpos($route, '//') === 0) {
            return '';
        }
        $query = '';
        $questionMark = strpos($route, '?');
        if ($questionMark !== false) {
            $query = substr($route, $questionMark + 1);
            $route = substr($route, 0, $questionMark);
        }
        if (!preg_match('#^(?:/[A-Za-z0-9._~-]+)+/?$#', $route)) {
            return '';
        }
        foreach (explode('/', trim($route, '/')) as $segment) {
            // No relative segments, so a route cannot climb out of the site
            if ($segment === '.' || $segment === '..') {
                return '';
            }
        }
        $parameters = self::parseOptions($query);
        return $route . ($parameters !== [] ? '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986) : '');
    }

    /**
     * @param array<string, mixed> $row
     */
    public function getSite(array $row): string
    {
        $site = (string)($row['tx_klimadashboard_site'] ?? '');
        return in_array($site, Settings::SITES, true) ? $site : $this->settings->getDefaultSite();
    }

    /**
     * @param array<string, mixed> $row
     */
    public function getRegion(array $row): string
    {
        $region = trim((string)($row['tx_klimadashboard_region_custom'] ?? ''));
        if ($region === '') {
            $region = (string)($row['tx_klimadashboard_region'] ?? '');
        }
        return preg_match('/^[0-9a-zA-Z-]+$/', $region) ? $region : '';
    }

    /**
     * @param array<string, mixed> $row
     */
    public function getLanguage(array $row, string $pageLanguage): string
    {
        $language = (string)($row['tx_klimadashboard_language'] ?? '');
        if ($language === '') {
            $language = $pageLanguage;
        }
        // Klimadashboard is available in German and English
        return $language === 'en' ? 'en' : 'de';
    }

    /**
     * Chart options are stored as a query string, e.g. "mode=bestand&historic=true".
     *
     * @return array<string, string>
     */
    public static function parseOptions(string $options): array
    {
        $parsed = [];
        parse_str($options, $parsed);
        $result = [];
        foreach ($parsed as $key => $value) {
            if (is_string($value) && $value !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', (string)$key)) {
                $result[(string)$key] = $value;
            }
        }
        return $result;
    }
}
