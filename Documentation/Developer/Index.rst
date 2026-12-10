..  include:: /Includes.rst.txt

..  _developer:

==============
For developers
==============

Rendering
=========

Each element renders an iframe pointing at the Klimadashboard embed route:

..  code-block:: text

    https://klimadashboard.de/embed/<chartId>?auto=true&region=<regionId>&lang=de&skin=<skinId>&notitle=true&<chart options>

An element can also point at an embed that is not a chart. Its route, taken
from the Directus collection `embeds`, replaces `/embed/<chartId>` and is stored
in the record:

..  code-block:: text

    https://klimadashboard.de/embed/maps/wind-power?auto=true&region=<regionId>&lang=de

`Klimadashboard\Typo3\Service\EmbedUrlBuilder::normalizeRoute()` accepts only
an absolute path on the selected site, without host, scheme or `..` segments.
Parameters the route carries are defaults; the element's own chart options win.

With `auto=true` the embed reports its height via `postMessage`
(`{type: 'klimadashboard-resize', height}`). The script
:file:`Resources/Public/JavaScript/embed.js` resizes the matching iframe after
checking the sender's origin and window. Fixed-height elements omit `auto`.

The data processor `Klimadashboard\Typo3\DataProcessing\EmbedProcessor`
provides `{klimadashboard.url}`, `{klimadashboard.title}`,
`{klimadashboard.autoHeight}`, `{klimadashboard.consent}` and more to the
template.

:guilabel:`Maximum width (px)` is rendered as a scoped rule for that element
(`{klimadashboard.style}`, e.g. `.klimadashboard-embed-12{max-width:600px;
margin-inline:auto}`) through `f:asset.css`, not as an inline `style` attribute,
so it also works under a strict frontend Content Security Policy.

APIs used
=========

All endpoints are public and read-only; responses are cached in the cache
`klimadashboard`.

..  list-table::
    :header-rows: 1

    *   -   Endpoint
        -   Used for
    *   -   `base.klimadashboard.org/items/charts`
        -   Chart picker and iframe titles
    *   -   `base.klimadashboard.org/items/regions`
        -   Region select
    *   -   `base.klimadashboard.org/items/embeds`
        -   Embeds that are not a chart, see :ref:`configuration`
    *   -   `klimadashboard.*/api/skins`
        -   Skin select (`fetchSkins`)
    *   -   `klimadashboard.*/api/embed-options/<chartId>`
        -   Chart-specific options

Chart options are stored as a query string in
`tt_content.tx_klimadashboard_options`, e.g. `mode=bestand`.

Clear the API cache with :guilabel:`Flush all caches` or
`vendor/bin/typo3 cache:flush`.
