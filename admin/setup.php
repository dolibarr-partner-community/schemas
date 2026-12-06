<?php
/* Copyright (C) 2026 Dolibarr Partner Community
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    admin/setup.php
 * \ingroup schemas
 * \brief   Setup page for module Schemas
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

global $conf, $db, $langs, $user;

$langs->loadLangs(['admin', 'schemas@schemas']);

if (!$user->admin) {
    accessforbidden();
}

$action = GETPOST('action', 'aZ09');

if ($action === 'save') {
    $enabledElements = GETPOST('enabled_elements', 'array:aZ09');
    $supported       = array_keys(schemasGetSupportedElements());
    $cleanElements   = array_values(array_intersect(is_array($enabledElements) ? $enabledElements : [], $supported));

    dolibarr_set_const($db, 'SCHEMAS_ENABLED_ELEMENTS', implode(',', $cleanElements), 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'SCHEMAS_CATALOG_URL', trim(GETPOST('catalog_url', 'alpha')), 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'SCHEMAS_DOWNLOAD_URL', trim(GETPOST('download_url', 'alpha')), 'chaine', 0, '', $conf->entity);

    setEventMessages($langs->trans('SetupSaved'), []);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$form = new Form($db);

llxHeader('', $langs->trans('SchemasSetup'));

$linkBack = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($langs->trans('SchemasSetup'), $linkBack, 'title_setup');

$head = schemasAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans('SchemasSetup'), -1, 'generic');

$currentEnabled = schemasGetEnabledElements();
$supportedList  = [];
foreach (schemasGetSupportedElements() as $elemKey => $meta) {
    $supportedList[$elemKey] = $langs->trans($meta['label']);
}

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="save">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>' . $langs->trans('Parameter') . '</td><td>' . $langs->trans('Value') . '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SchemasEnabledElements') . '</td><td>';
print $form->multiselectarray('enabled_elements', $supportedList, $currentEnabled, 0, 0, 'minwidth400');
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SchemasCatalogUrl') . '</td><td>';
print '<input type="text" name="catalog_url" class="minwidth400" value="' . dol_escape_htmltag(getDolGlobalString('SCHEMAS_CATALOG_URL', 'https://schemas.cap-rel.fr/catalog.php')) . '">';
print '</td></tr>';

print '<tr class="oddeven"><td>' . $langs->trans('SchemasDownloadUrl') . '</td><td>';
print '<input type="text" name="download_url" class="minwidth400" value="' . dol_escape_htmltag(getDolGlobalString('SCHEMAS_DOWNLOAD_URL', 'https://schemas.cap-rel.fr/download.php?uuid=%s')) . '">';
print '</td></tr>';

print '</table>';
print '<div class="center"><input type="submit" class="button" value="' . dol_escape_htmltag($langs->trans('Save')) . '"></div>';
print '</form>';

print dol_get_fiche_end();

llxFooter();
$db->close();
