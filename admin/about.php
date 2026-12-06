<?php
/* Copyright (C) 2026 Dolibarr Partner Community
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    admin/about.php
 * \ingroup schemas
 * \brief   About page for module Schemas
 */

$res = 0;
if (!$res && file_exists('../../main.inc.php')) {
    $res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
    $res = @include '../../../main.inc.php';
}
if (!$res && file_exists('../../../../main.inc.php')) {
    $res = @include '../../../../main.inc.php';
}
if (!$res) {
    die('Include of main fails');
}

require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once __DIR__ . '/../lib/schemas.lib.php';

global $db, $langs, $user;

$langs->loadLangs(['admin', 'schemas@schemas']);

if (!$user->admin) {
    accessforbidden();
}

llxHeader('', $langs->trans('About'));

$linkBack = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($langs->trans('SchemasSetup'), $linkBack, 'title_setup');

$head = schemasAdminPrepareHead();
print dol_get_fiche_head($head, 'about', $langs->trans('About'), -1, 'generic');

print '<p>' . $langs->trans('SchemasDescriptionLong') . '</p>';
print '<p><a href="https://github.com/dolibarr-partner-community/schemas" target="_blank" rel="noopener">github.com/dolibarr-partner-community/schemas</a></p>';

print dol_get_fiche_end();

llxFooter();
$db->close();
