..  include:: /Includes.rst.txt

..  _configuration:

=============
Configuration
=============

Extension configuration
=======================

:guilabel:`Admin Tools > Settings > Extension Configuration > klimadashboard`

..  list-table::
    :header-rows: 1
    :widths: 25 30 45

    *   -   Setting
        -   Default
        -   Description
    *   -   `baseUrlDe`, `baseUrlAt`, `baseUrlOrg`
        -   `https://klimadashboard.de` …
        -   Hosts the charts are embedded from, e.g. for a staging instance.
    *   -   `defaultSite`
        -   `de`
        -   Site used when an element has none set.
    *   -   `directusUrl`
        -   `https://base.klimadashboard.org`
        -   Public Klimadashboard data API (charts, regions).
    *   -   `cacheLifetime`
        -   `14400`
        -   Cache lifetime of API responses in seconds.
    *   -   `excludeChartTypes`
        -   `test*`
        -   Chart types hidden from the chart select (comma separated,
            wildcards allowed).
    *   -   `regionLayers`
        -   `group,state,district,metropolitan_region`
        -   Region levels offered in the region select.
    *   -   `regionCountries`
        -   `DE,AT`
        -   Countries offered in the region select.
    *   -   `skins`
        -   (empty)
        -   Additional design skins, as `id:Label`, comma separated, e.g.
            `my-skin:My organisation`. They are merged into the list from
            Klimadashboard and win over it.
    *   -   `embedsCollection`
        -   `embeds`
        -   Directus collection the embeds that are not a chart are read from.
            Empty switches the lookup off.
    *   -   `fetchSkins`
        -   on
        -   Load the list of design skins from
            :file:`<defaultSite>/api/skins`. While that endpoint is not
            deployed it answers `404`, which is cached like a response, and the
            select falls back to the `skins` setting.
    *   -   `backendPreview`
        -   on
        -   Show a live preview of the chart in the editing form. The preview is
            loaded from Klimadashboard with the editor's browser.
    *   -   `consent`
        -   off
        -   Load charts only after a click by default.
    *   -   `privacyUrl`
        -   Klimadashboard privacy policy
        -   Linked in the click-to-load notice.

..  note::
    TYPO3 keeps the extension configuration an installation has already saved,
    so a changed default does not reach it. After updating from 1.1.x, add
    `metropolitan_region` to `regionLayers` yourself if you want the
    metropolitan regions in the region select. Settings that are new in a
    release — `embedsCollection`, and `fetchSkins` for installations that never
    saved it — are added with their default.

Page TSconfig
=============

All fields are normal TCA fields, so the usual Page TSconfig applies. Preselect
a skin and the site, and remove options editors should not use:

..  code-block:: typoscript
    :caption: EXT:my_sitepackage/Configuration/page.tsconfig

    TCAdefaults.tt_content {
        tx_klimadashboard_skin = my-skin
        tx_klimadashboard_site = de
    }
    TCEFORM.tt_content.tx_klimadashboard_site.removeItems = at,org

Embeds in Directus
==================

The embeds that are not a chart are maintained in the Directus collection
`embeds` at :file:`base.klimadashboard.org` and read with the Public role. A new
embed therefore needs neither an update of this extension nor a change in TYPO3.

The collection is optional: if it does not exist or is not readable publicly,
Directus answers `403`, the list stays empty and everything else keeps working.

..  note::
    Design skins are **not** kept in Directus. A skin is fonts, logos and
    colours defined in klimadashboard-core, which publishes the list at
    :file:`/api/skins`; see `fetchSkins` above.

Collection `embeds`
-------------------

..  list-table::
    :header-rows: 1
    :widths: 20 20 60

    *   -   Field
        -   Type
        -   Meaning
    *   -   `id`
        -   String, primary key, entered manually
        -   Only used inside Directus.
    *   -   `name`
        -   String
        -   Label in the chart select, in the group :guilabel:`Other embeds`.
            `label` and `title` are accepted too.
    *   -   `name_en`
        -   String, optional
        -   Label for an English backend.
    *   -   `route`
        -   String
        -   The path on the Klimadashboard site, starting with a slash, e.g.
            `/embed/maps/wind-power` or `/embed/maps/car-density?zoom=7`. The
            query string holds the defaults of that embed. `path` and `url` are
            accepted too.
    *   -   `site`
        -   String, optional
        -   `de`, `at` or `org`; empty means the embed is offered on every site.
    *   -   `status`
        -   String, optional
        -   As above.

..  note::
    `route` must be an absolute path on the Klimadashboard site. A value with a
    host, a scheme or a `..` segment is ignored, so an entry in Directus can
    never point the iframe at another domain.

..  note::
    :guilabel:`Chart options` are offered for charts only, because they come
    from :file:`/api/embed-options/<chartId>`. Parameters of an embed that is
    not a chart therefore belong in its `route`.

Permissions and caching
-----------------------

The **Public** policy needs read access to the collection
(:guilabel:`Settings > Access Policies > Public`). The extension sends no
`fields`, `filter` or `sort` with the request, so additional fields in the
collection do no harm.

The list is cached for `cacheLifetime` (4 hours by default). After a change in
Directus, flush the TYPO3 caches to see it immediately.

Styling
=======

The click-to-load notice uses CSS custom properties, which you can override in
your site CSS:

..  code-block:: css

    .klimadashboard-embed {
        --klimadashboard-consent-bg: #f3f4f6;
        --klimadashboard-consent-color: #1f2937;
        --klimadashboard-button-bg: #1f6f5c;
        --klimadashboard-button-color: #ffffff;
        --klimadashboard-focus: #1f2937;
    }

The template can be overridden with a higher
`tt_content.klimadashboard_chart.templateRootPaths` entry; the template name is
`KlimadashboardChart`.
