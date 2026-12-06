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
 * \file    object_schemas.php
 * \ingroup schemas
 * \brief   Dedicated object tab displaying and editing a linked schema's fields
 */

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

require_once __DIR__ . '/lib/schemas.lib.php';
require_once __DIR__ . '/class/schema.class.php';
require_once __DIR__ . '/class/schemavalue.class.php';

global $conf, $db, $hookmanager, $langs, $user;

$element  = GETPOST('element', 'aZ09');
$objectId = GETPOSTINT('id');
$schemaId = GETPOSTINT('schema_id');
$action   = GETPOST('action', 'aZ09');
$cancel   = GETPOST('cancel', 'alpha');
$attr     = GETPOST('attribute', 'aZ09');

$desc = schemasGetElementDescriptor($element);
if (!isModEnabled('schemas') || $desc === null || $objectId <= 0) {
    accessforbidden();
}

require_once DOL_DOCUMENT_ROOT . $desc['class_file'];
require_once DOL_DOCUMENT_ROOT . $desc['lib_file'];

$langs->loadLangs(array_merge(['schemas@schemas', 'other'], $desc['langfiles']));

$className = $desc['class_name'];
$object    = new $className($db);
if ($object->fetch($objectId) <= 0) {
    accessforbidden($langs->trans('ErrorRecordNotFound'));
}

// Object access check
$permMod = $desc['perm_mod'];
$canRead = $user->hasRight($permMod, 'lire') || $user->hasRight($permMod, 'read') || $user->hasRight('schemas', 'read');
if ($object->element === 'product' && (int) $object->type === 1) {
    $canRead = $canRead || $user->hasRight('service', 'lire') || $user->hasRight('service', 'read');
}
if (!$canRead) {
    accessforbidden();
}

$canWrite = $user->hasRight($permMod, 'creer') || $user->hasRight($permMod, 'create') || $user->hasRight($permMod, 'write') || $user->hasRight('schemas', 'write');
if ($object->element === 'product' && (int) $object->type === 1) {
    $canWrite = $canWrite || $user->hasRight('service', 'creer') || $user->hasRight('service', 'write');
}

$linkedSchemas = Schema::fetchForObject($db, (string) $object->element, (int) $object->id, true);
if ($schemaId <= 0 && !empty($linkedSchemas)) {
    $first    = reset($linkedSchemas);
    $schemaId = (int) $first->id;
}

$schema = ($schemaId > 0 && isset($linkedSchemas[$schemaId])) ? $linkedSchemas[$schemaId] : null;
$selfUrl = dol_buildpath('/schemas/object_schemas.php', 1) . '?element=' . urlencode((string) $object->element) . '&id=' . ((int) $object->id) . '&schema_id=' . ((int) $schemaId);
$cardUrl = dol_buildpath($desc['card_url'], 1) . '?id=' . ((int) $object->id);

// Ensure card hooks run inside *_prepare_head so all module tabs and schema tabs appear identically to card.php
$hookmanager->initHooks([
    $object->element === 'product' && (int) $object->type === 1 ? 'servicecard' : $desc['card_url'],
    $desc['tab_type'] . 'card',
    'schemasobjecttab',
]);

/*
 * Actions
 */

if ($cancel !== '') {
    header('Location: ' . $selfUrl);
    exit;
}

if ($action === 'update_all' && $canWrite && $schema !== null) {
    $saver = new SchemaValue($db);
    $res   = $saver->saveFromPost($schema, (string) $object->element, (int) $object->id, $user, '');
    if ($res < 0) {
        setEventMessages(empty($saver->errors) ? $saver->error : null, $saver->errors, 'errors');
        $action = 'edit';
    } else {
        setEventMessages($langs->trans('RecordSaved'), []);
        header('Location: ' . $selfUrl);
        exit;
    }
}

if ($action === 'update_schema_extra' && $canWrite && $schema !== null && $attr !== '') {
    $saver = new SchemaValue($db);
    $res   = $saver->saveFromPost($schema, (string) $object->element, (int) $object->id, $user, $attr);
    if ($res < 0) {
        setEventMessages(empty($saver->errors) ? $saver->error : null, $saver->errors, 'errors');
        $action = 'edit_schema_extra';
    } else {
        setEventMessages($langs->trans('RecordSaved'), []);
        header('Location: ' . $selfUrl);
        exit;
    }
}

if ($action === 'schemas_detach' && $canWrite && $schema !== null) {
    if ($schema->unlinkFromObject((string) $object->element, (int) $object->id) > 0) {
        setEventMessages($langs->trans('SchemaDetached'), []);
        header('Location: ' . $cardUrl);
        exit;
    }
    setEventMessages($schema->error, [], 'errors');
}

/*
 * View
 */

$form     = new Form($db);
$headFunc = $desc['head_func'];
$head     = $headFunc($object);

$title = $object->ref . ($schema !== null ? ' - ' . $schema->label : ' - ' . $langs->trans('SchemasTypologies'));
llxHeader('', $title);

$activeTab = ($schema !== null) ? 'schema_' . ((int) $schema->id) : '';
print dol_get_fiche_head($head, $activeTab, $title, -1, $desc['picto']);

$linkback = '<a href="' . dol_buildpath($desc['list_url'], 1) . '">' . $langs->trans('BackToList') . '</a>';
$moreparam = '&element=' . urlencode((string) $object->element) . '&schema_id=' . ((int) $schemaId);
dol_banner_tab($object, 'id', $linkback, 1, 'rowid', 'ref', '', $moreparam);

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

if ($schema === null) {
    print '<div class="info margintoponly">' . $langs->trans('SchemasNoneLinked') . '</div>';
    print '<div class="tabsAction"><a class="butAction" href="' . $cardUrl . '">' . $langs->trans('Back') . '</a></div>';
    print '</div>';
    print dol_get_fiche_end();
    llxFooter();
    $db->close();
    exit;
}

$values   = SchemaValue::fetchForObject($db, (string) $object->element, (int) $object->id, (int) $schema->id);
$progress = schemasCountProgress($schema, $values);

print '<table class="border centpercent tableforfield">';
print '<tr>';
print '<td class="titlefield">' . $langs->trans('Schema') . '</td>';
print '<td>';
print '<span class="fas fa-cubes paddingright opacitymedium"></span>';
print '<strong>' . dol_escape_htmltag($schema->label) . '</strong>';
if (!empty($schema->schema_kind)) {
    print ' <span class="badge badge-info marginleftonly">' . dol_escape_htmltag($schema->schema_kind) . '</span>';
}
print ' <span class="badge badge-status4 marginleftonly">' . $progress['filled'] . ' / ' . $progress['total'] . '</span>';
$schemaDefUrl = dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . ((int) $schema->id);
print ' <a class="marginleftonly small" href="' . $schemaDefUrl . '" title="' . dol_escape_htmltag($langs->trans('SchemaViewDefinition')) . '"><span class="fas fa-external-link-alt"></span></a>';
if (!empty($schema->description)) {
    print '<br><span class="opacitymedium small">' . dol_escape_htmltag($schema->description) . '</span>';
}
print '</td>';
print '</tr>';
print '</table>';

$isEditingAll = ($action === 'edit' && $canWrite);

if ($isEditingAll) {
    print '<form method="POST" action="' . dol_escape_htmltag($selfUrl) . '" enctype="multipart/form-data">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="update_all">';
}

print '<table class="border centpercent tableforfield margintoponly">';
print schemasRenderSchemaRows($schema, $object, $values, $action, $canWrite, $selfUrl, $attr);
print '</table>';

print '<div class="tabsAction">';
if ($isEditingAll) {
    print '<input type="submit" class="butAction" value="' . dol_escape_htmltag($langs->trans('Save')) . '">';
    print ' <input type="submit" class="butAction butActionDelete" name="cancel" value="' . dol_escape_htmltag($langs->trans('Cancel')) . '">';
} elseif ($canWrite) {
    print '<a class="butAction" href="' . $selfUrl . '&action=edit&token=' . newToken() . '">' . $langs->trans('Modify') . '</a>';
    print ' <a class="butActionDelete" href="' . $selfUrl . '&action=schemas_detach&token=' . newToken() . '">' . $langs->trans('SchemaDetach') . '</a>';
}
print '</div>';

if ($isEditingAll) {
    print '</form>';
}

print '</div>';
print dol_get_fiche_end();

llxFooter();
$db->close();
