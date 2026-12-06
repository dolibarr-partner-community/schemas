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
 * \file    schema_list.php
 * \ingroup schemas
 * \brief   List of schemas and JSON schema importer (local or remote catalog)
 */

// Load Dolibarr environment (works from custom/schemas or core htdocs/schemas)
$res = 0;
if (!$res && file_exists('../main.inc.php')) {
    $res = @include '../main.inc.php';
}
if (!$res && file_exists('../../main.inc.php')) {
    $res = @include '../../main.inc.php';
}
if (!$res && file_exists('../../../main.inc.php')) {
    $res = @include '../../../main.inc.php';
}
if (!$res) {
    die('Include of main fails');
}

require_once __DIR__ . '/class/schema.class.php';
require_once __DIR__ . '/class/schemacatalog.class.php';

global $db, $langs, $user;

$langs->loadLangs(['schemas@schemas', 'other']);

if (!$user->hasRight('schemas', 'read')) {
    accessforbidden();
}

$action     = GETPOST('action', 'aZ09');
$search     = trim(GETPOST('search', 'alphanohtml'));
$searchKind = trim(GETPOST('search_kind', 'aZ09'));
$sortfield  = GETPOST('sortfield', 'aZ09') ?: 'label';
$sortorder  = GETPOST('sortorder', 'aZ09') ?: 'ASC';

$canWrite = $user->hasRight('schemas', 'write');
$catalog  = new SchemaCatalog($db);

if ($action === 'import_json' && $canWrite) {
    $rawJson = '';
    if (!empty($_FILES['schema_file']['tmp_name']) && is_uploaded_file($_FILES['schema_file']['tmp_name'])) {
        $rawJson = (string) file_get_contents($_FILES['schema_file']['tmp_name']);
    } else {
        $rawJson = (string) GETPOST('schema_json', 'restricthtml');
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        setEventMessages($langs->trans('SchemasInvalidJson'), [], 'errors');
    } else {
        $update = (bool) GETPOSTINT('update_existing');
        $resId  = $catalog->importFromJson($decoded, $user, $update);
        if ($resId > 0) {
            $msg = $catalog->alreadyPresent && !$update ? 'SchemasAlreadyImported' : 'SchemasImportSuccess';
            setEventMessages($langs->trans($msg), []);
            header('Location: ' . dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . $resId);
            exit;
        }
        setEventMessages($langs->trans($catalog->error ?: 'Error'), [], 'errors');
    }
}

if ($action === 'import_remote' && $canWrite) {
    $uuid = trim(GETPOST('remote_uuid', 'aZ09'));
    $lang = trim(GETPOST('remote_lang', 'aZ09'));
    $resId = $catalog->importRemoteByUuid($uuid, $user, $lang);
    if ($resId > 0) {
        setEventMessages($langs->trans($catalog->alreadyPresent ? 'SchemasAlreadyImported' : 'SchemasImportSuccess'), []);
        header('Location: ' . dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . $resId);
        exit;
    }
    setEventMessages($langs->trans($catalog->error ?: 'Error'), [], 'errors');
}

if ($action === 'seed_bundled' && $canWrite) {
    $nb = $catalog->importFromDirectory(__DIR__ . '/schemas', $user, true);
    if ($nb >= 0) {
        setEventMessages($langs->trans('SchemasSeededCount', $nb), []);
    } else {
        setEventMessages($langs->trans($catalog->error ?: 'Error'), [], 'errors');
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$schemaHelper = new Schema($db);
$filter       = [];
if ($search !== '') {
    $filter['search'] = $search;
}
if ($searchKind !== '') {
    $filter['schema_kind'] = $searchKind;
}
$schemas = $schemaHelper->fetchAll($sortorder, $sortfield, 0, 0, $filter);
if (!is_array($schemas)) {
    $schemas = [];
}

llxHeader('', $langs->trans('SchemasListTitle'));

print load_fiche_titre($langs->trans('SchemasListTitle'), '', 'generic');

// Search / filter bar
print '<form method="GET" action="' . $_SERVER['PHP_SELF'] . '">';
print '<div class="fichecenter">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre_filter">';
print '<td class="liste_titre">';
print $langs->trans('Search') . ': <input type="text" class="flat minwidth200" name="search" value="' . dol_escape_htmltag($search) . '">';
print ' &nbsp; ' . $langs->trans('SchemaKind') . ': <input type="text" class="flat width125" name="search_kind" value="' . dol_escape_htmltag($searchKind) . '">';
print ' <input type="submit" class="button smallpaddingimp" value="' . dol_escape_htmltag($langs->trans('Search')) . '">';
print '</td>';
if ($canWrite) {
    print '<td class="liste_titre right">';
    print '<a class="butAction smallpaddingimp" href="' . $_SERVER['PHP_SELF'] . '?action=seed_bundled&token=' . newToken() . '">' . $langs->trans('SchemasRefreshBundled') . '</a>';
    print '</td>';
}
print '</tr>';
print '</table>';
print '</div>';
print '</form>';

// Table of installed schemas
$param = '';
if ($search !== '') {
    $param .= '&search=' . urlencode($search);
}
if ($searchKind !== '') {
    $param .= '&search_kind=' . urlencode($searchKind);
}

print '<div class="div-table-responsive">';
print '<table class="tagtable liste">';
print '<tr class="liste_titre">';
print_liste_field_titre('Label', $_SERVER['PHP_SELF'], 'label', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('SchemaTechnicalName', $_SERVER['PHP_SELF'], 'name', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('SchemaKind', $_SERVER['PHP_SELF'], 'schema_kind', '', $param, '', $sortfield, $sortorder);
print_liste_field_titre('SchemaUUID', $_SERVER['PHP_SELF'], 'uuid', '', $param, '', $sortfield, $sortorder);
print '<th class="center">' . $langs->trans('SchemasNbFields') . '</th>';
print '<th class="center">' . $langs->trans('SchemasNbLinks') . '</th>';
print_liste_field_titre('Status', $_SERVER['PHP_SELF'], 'active', '', $param, 'class="center"', $sortfield, $sortorder);
print '</tr>';

if (empty($schemas)) {
    print '<tr class="oddeven"><td colspan="7"><span class="opacitymedium">' . $langs->trans('None') . '</span></td></tr>';
} else {
    foreach ($schemas as $schema) {
        $fields   = $schema->fetchFields();
        $nbFields = 0;
        foreach ($fields as $f) {
            if ($f->type !== 'separate') {
                $nbFields++;
            }
        }
        $nbLinks = max(0, $schema->countLinkedObjects());
        $cardUrl = dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . ((int) $schema->id);

        print '<tr class="oddeven">';
        print '<td><a href="' . $cardUrl . '"><strong>' . dol_escape_htmltag($schema->label) . '</strong></a></td>';
        print '<td><code>' . dol_escape_htmltag($schema->name) . '</code></td>';
        print '<td>' . ($schema->schema_kind ? '<span class="badge badge-info">' . dol_escape_htmltag($schema->schema_kind) . '</span>' : '') . '</td>';
        print '<td class="small"><code>' . dol_escape_htmltag($schema->uuid) . '</code></td>';
        print '<td class="center">' . $nbFields . '</td>';
        print '<td class="center">' . $nbLinks . '</td>';
        print '<td class="center">' . dolGetStatus($schema->active ? $langs->trans('Enabled') : $langs->trans('Disabled'), '', '', $schema->active ? 'status4' : 'status8', 5) . '</td>';
        print '</tr>';
    }
}

print '</table>';
print '</div>';

// Import JSON / Remote UUID section
if ($canWrite) {
    print '<br>';
    print load_fiche_titre($langs->trans('SchemasImportTitle'), '', '');
    print '<form method="POST" enctype="multipart/form-data" action="' . $_SERVER['PHP_SELF'] . '">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="import_json">';
    print '<table class="border centpercent">';
    print '<tr><td class="titlefield">' . $langs->trans('SchemasImportFile') . '</td><td><input type="file" name="schema_file" accept=".json,application/json"></td></tr>';
    print '<tr><td>' . $langs->trans('SchemasImportPasteJson') . '</td><td><textarea name="schema_json" rows="5" class="quatrevingtpercent"></textarea></td></tr>';
    print '<tr><td>' . $langs->trans('SchemasUpdateExisting') . '</td><td><input type="checkbox" name="update_existing" value="1"></td></tr>';
    print '</table>';
    print '<div class="center"><input type="submit" class="button" value="' . dol_escape_htmltag($langs->trans('SchemasImportBtn')) . '"></div>';
    print '</form>';

    print '<br>';
    print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="import_remote">';
    print '<table class="border centpercent">';
    print '<tr><td class="titlefield">' . $langs->trans('SchemasImportRemoteUuid') . '</td>';
    print '<td><input type="text" name="remote_uuid" class="minwidth300" placeholder="ex. 53556bdfd21f2f72ae697eacd54bdbc5">';
    print ' &nbsp; ' . $langs->trans('Language') . ': <input type="text" name="remote_lang" class="width50" value="' . dol_escape_htmltag(substr($langs->defaultlang, 0, 2)) . '">';
    print ' <input type="submit" class="button smallpaddingimp" value="' . dol_escape_htmltag($langs->trans('SchemasImportRemoteBtn')) . '"></td></tr>';
    print '</table>';
    print '</form>';
}

llxFooter();
$db->close();
