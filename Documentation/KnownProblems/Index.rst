..  include:: /Includes.rst.txt

..  _known-problems:

==============
Known problems
==============

*   The language setting `en` currently translates only the server-rendered
    snapshot of a chart; the interactive chart is shown in German.
*   Design skins have no effect until the skin feature of klimadashboard-core
    is deployed. Until then :file:`/api/skins` answers `404` and the select
    falls back to the `skins` setting.

Report issues at
`GitHub <https://github.com/klimadashboard/typo3-klimadashboard/issues>`__.
