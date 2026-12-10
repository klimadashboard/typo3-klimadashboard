<?php

declare(strict_types=1);

namespace Klimadashboard\Typo3\DataProcessing;

use Klimadashboard\Typo3\Service\EmbedUrlBuilder;
use Klimadashboard\Typo3\Service\KlimadashboardApi;
use Klimadashboard\Typo3\Service\Settings;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Provides {klimadashboard} to the content element template: embed URL, iframe title,
 * height mode, consent placeholder settings and the allowed origins for the resize script.
 */
class EmbedProcessor implements DataProcessorInterface
{
    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        $settings = GeneralUtility::makeInstance(Settings::class);
        $urlBuilder = GeneralUtility::makeInstance(EmbedUrlBuilder::class);
        $row = $processedData['data'];

        $language = $urlBuilder->getLanguage($row, $this->getPageLanguage($cObj));
        $site = $urlBuilder->getSite($row);
        $chartId = (string)($row['tx_klimadashboard_chart'] ?? '');
        $height = (int)($row['tx_klimadashboard_height'] ?? 0);
        $consent = (string)($row['tx_klimadashboard_consent'] ?? '');

        $api = GeneralUtility::makeInstance(KlimadashboardApi::class);
        $regionName = $api->getRegions()[$urlBuilder->getRegion($row)]['name'] ?? '';
        if ($chartId !== '' && $chartId[0] === '/') {
            // A route from Directus instead of a chart: its own name is the iframe title
            $route = EmbedUrlBuilder::normalizeRoute($chartId);
            $title = (string)($api->getEmbeds($language)[$route]['label'] ?? '');
        } else {
            $title = $chartId !== '' ? $api->getChartTitle($chartId, $language, $regionName) : '';
        }
        $baseUrl = $settings->getBaseUrl($site);

        // 0 means the element uses the full width of its column
        $maxWidth = (int)($row['tx_klimadashboard_maxwidth'] ?? 0);
        $maxWidth = $maxWidth > 0 ? min($maxWidth, 4000) : 0;
        $styleId = 'klimadashboard-embed-' . (int)($row['uid'] ?? 0);

        $processedData[(string)($processorConfiguration['as'] ?? 'klimadashboard')] = [
            'url' => $urlBuilder->build($row, $this->getPageLanguage($cObj)),
            'title' => $title,
            'language' => $language,
            'autoHeight' => $height === 0,
            'height' => $height > 0 ? $height : 450,
            'consent' => $consent === '' ? $settings->isConsentEnabled() : $consent === 'on',
            'maxWidth' => $maxWidth,
            // Class and <style> identifier for the max width, unique per content element.
            // The rule is built here, not in Fluid, where the braces would be parsed as an array.
            'styleId' => $styleId,
            'classes' => 'klimadashboard-embed' . ($maxWidth > 0 ? ' ' . $styleId : ''),
            'style' => $maxWidth > 0 ? '.' . $styleId . '{max-width:' . $maxWidth . 'px;margin-inline:auto}' : '',
            'host' => (string)parse_url($baseUrl, PHP_URL_HOST),
            'privacyUrl' => $settings->getPrivacyUrl(),
            'origins' => implode(' ', $settings->getAllowedOrigins()),
        ];
        return $processedData;
    }

    private function getPageLanguage(ContentObjectRenderer $cObj): string
    {
        $request = method_exists($cObj, 'getRequest') ? $cObj->getRequest() : ($GLOBALS['TYPO3_REQUEST'] ?? null);
        $siteLanguage = $request !== null ? $request->getAttribute('language') : null;
        if ($siteLanguage === null) {
            return 'de';
        }
        if (method_exists($siteLanguage, 'getLocale') && is_object($siteLanguage->getLocale())) {
            return (string)$siteLanguage->getLocale()->getLanguageCode();
        }
        return method_exists($siteLanguage, 'getTwoLetterIsoCode') ? (string)$siteLanguage->getTwoLetterIsoCode() : 'de';
    }
}
