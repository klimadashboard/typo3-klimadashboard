# Changelog

## 1.2.0 – 2026-12-10

### Added

- **Hide headline.** A new checkbox on the *Chart* tab suppresses the chart's own title and the
  summarising sentence below it (`notitle=true` in the embed URL), for pages that already carry a
  heading above the element. Independent of *Hide explanatory text*, which uses `showtext=false`.
  The live preview in the editing form follows it like the other display settings, and the
  embed link in the page module carries it.
- **Maximum width (px).** A new field next to *Fixed height*. Above that width the embed stays
  centred in its column; `0` (default) keeps the full width. The rule is written as a scoped
  `<style>` block for that element, so it works under a strict frontend Content Security Policy,
  and the live preview in the editing form applies it as well.
- **Embeds that are not a chart.** The chart select now also offers routes maintained in the
  Directus collection `embeds`, in their own group *Other embeds* — for example
  `/embed/maps/wind-power` or `/embed/electric-cars`. A route may carry its own query string
  (`/embed/maps/car-density?zoom=7`), whose parameters are defaults for that embed. New embeds are
  published in Directus; the extension does not need an update for them. Routes are validated: only absolute paths on the selected Klimadashboard site are accepted,
  never another host.

### Changed

- `regionLayers` now includes `metropolitan_region` by default, so the European Metropolitan Region
  Nuremberg is selectable in the region select. TYPO3 keeps an extension configuration that was
  saved once, so installations updating from 1.1.x have to add `metropolitan_region` to
  `regionLayers` themselves.
- `tt_content.tx_klimadashboard_chart` grew from 64 to 255 characters, because it now also stores
  embed routes.
- `fetchSkins` is on by default now. The skin list belongs to klimadashboard-core, which defines a
  skin in code (fonts, logos, colours) and publishes it at `/api/skins`; the `skins` setting still
  overrides that list. While the endpoint is not deployed it answers `404`, which is cached like a
  response.
- A Directus collection that does not exist or is not readable publicly answers `403`; that answer
  is now cached like a `404` instead of being retried on every request.

## 1.1.0 – 2026-11-12

### Added

- **Live preview in the editing form.** The *Chart* tab shows the selected chart as it will appear on
  the site and follows the form while editing: chart, site, language, region, chart options, skin,
  hidden explanatory text and fixed height. Nothing is saved to show it, and the preview can be
  switched off with the new `backendPreview` setting.
- Content-Security-Policy `frame-src` for the Klimadashboard domains is now also added to the backend
  scope on TYPO3 v12+, which the preview needs.

### Fixed

- The *Appearance* tab of the content element kept its label on TYPO3 11.5 and 12.4. Those versions
  have no `appearance` entry in the core tab labels, so the tab was unnamed and its fields (frame,
  spacing, section index, link to top) ended up at the bottom of the *Chart* tab.
- The chart, region and design skin selects stay in the editing form on TYPO3 14 when their list is
  empty, e.g. while the Klimadashboard API is unreachable on a cold cache (`showIfEmpty`). TYPO3 14
  otherwise removes a select without selectable items from the form.
- `fetchSkins` is off by default: `/api/skins` is not deployed on the Klimadashboard sites yet and
  answers 404.
- Documentation: the embed reports the view to Klimadashboard's own analytics
  (`analytics.klimadashboard.org`); this is now stated in the privacy chapter, the README and the
  click-to-load notice instead of claiming that the charts do not track. No cookies are set.

## 1.0.1 – 2026-10-29

- No design skins are preconfigured any more; skins come from Klimadashboard (`/api/skins`) or the
  `skins` setting.
- Neutral example content in the documentation and screenshots.

## 1.0.0 – 2026-10-29

First release.

- Content element "Klimadashboard chart" for TYPO3 11.5, 12.4, 13.4 and 14.3.
- Chart picker and region select loaded from the public Klimadashboard API and cached; the last good
  response is used if the API is unreachable.
- Per element: Klimadashboard site (de/at/org), language, region, chart-specific options
  (`/api/embed-options`), design skin (`/api/skins` plus configured list), hiding the explanatory text,
  automatic or fixed height, click-to-load.
- Auto-height via `postMessage`, with sender origin and frame checks; no external scripts.
- Optional two-click mode (global or per element).
- Content-Security-Policy `frame-src` for the Klimadashboard domains on TYPO3 v12+.
- Page module preview, new content element wizard entry, German and English labels.
