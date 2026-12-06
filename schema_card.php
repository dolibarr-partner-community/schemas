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
 * \file    schema_card.php
 * \ingroup schemas
 * \brief   Schema detail card showing metadata, fields (llx_extrafields_schemas) and JSON download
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

global $db, $langs, $user;

$langs->loadLangs(['schemas@schemas', 'other']);

if (!$user->hasRight('schemas', 'read')) {
    accessforbidden();
}

$id     = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');

$object = new Schema($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
    accessforbidden($langs->trans('RecordNotFound'));
}

if ($action === 'download_json') {
    $filename = preg_replace('/[^a-z0-9_-]+/i', '_', $object->name) . '.json';
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $object->json_schema;
    $db->close();
    exit;
}

if ($action === 'confirm_delete' && GETPOST('confirm', 'alpha') === 'yes' && $user->hasRight('schemas', 'delete')) {
    $resDel = $object->delete($user);
    if ($resDel > 0) {
        setEventMessages($langs->trans('RecordDeleted'), []);
        header('Location: ' . dol_buildpath('/schemas/schema_list.php', 1));
        exit;
    }
    setEventMessages($langs->trans($object->error ?: 'Error'), [], 'errors');
    $action = '';
}

$form = new Form($db);

llxHeader('', $object->label);

if ($action === 'delete') {
    print $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id), $langs->trans('DeleteSchema'), $langs->trans('ConfirmDeleteSchema'), 'confirm_delete', '', 0, 1);
}

$head = schemasPrepareHead($object);
print dol_get_fiche_head($head, 'card', $langs->trans('Schema'), -1, 'generic');

$linkBack = '<a href="' . dol_buildpath('/schemas/schema_list.php', 1) . '">' . $langs->trans('BackToList') . '</a>';
dol_banner_tab($object, 'id', $linkBack, 1, 'rowid', 'label');

print '<div class="fichecenter">';
print '<table class="border centpercent tableforfield">';
print '<tr><td class="titlefield">' . $langs->trans('SchemaUUID') . '</td><td><code>' . dol_escape_htmltag($object->uuid) . '</code></td></tr>';
print '<tr><td>' . $langs->trans('SchemaTechnicalName') . '</td><td><code>' . dol_escape_htmltag($object->name) . '</code></td></tr>';
print '<tr><td>' . $langs->trans('SchemaKind') . '</td><td>' . dol_escape_htmltag((string) $object->schema_kind) . '</td></tr>';
print '<tr><td>' . $langs->trans('Description') . '</td><td>' . dol_nl2br(dol_escape_htmltag($object->description)) . '</td></tr>';
print '<tr><td>' . $langs->trans('SchemasNbLinks') . '</td><td>' . max(0, $object->countLinkedObjects()) . '</td></tr>';
print '</table>';
print '</div>';

print dol_get_fiche_end();

print '<div class="tabsAction">';
print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&action=download_json">' . $langs->trans('SchemasDownloadJson') . '</a>';
if ($user->hasRight('schemas', 'delete')) {
    $canDelete = ($object->countLinkedObjects() === 0);
    if ($canDelete) {
        print '<a class="butActionDelete" href="' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&action=delete&token=' . newToken() . '">' . $langs->trans('Delete') . '</a>';
    } else {
        print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('SchemaHasLinkedObjects')) . '">' . $langs->trans('Delete') . '</span>';
    }
}
print '</div>';

$fields = $object->fetchFields();
print load_fiche_titre($langs->trans('SchemasFieldsList') . ' (' . count($fields) . ')', '', '');
print '<div class="div-table-responsive">';
print '<table class="tagtable liste">';
print '<tr class="liste_titre">';
print '<th>' . $langs->trans('Position') . '</th>';
print '<th>' . $langs->trans('Code') . '</th>';
print '<th>' . $langs->trans('Label') . '</th>';
print '<th>' . $langs->trans('Type') . '</th>';
print '<th class="center">' . $langs->trans('Required') . '</th>';
print '<th>' . $langs->trans('LangFile') . '</th>';
print '<th>' . $langs->trans('SchemasAiPrompt') . '</th>';
print '</tr>';

foreach ($fields as $f) {
    if (!empty($f->langs)) {
        $langs->load((string) $f->langs);
    }
    $isSep = ($f->type === 'separate');
    print '<tr class="' . ($isSep ? 'liste_titre' : 'oddeven') . '">';
    print '<td>' . ((int) $f->pos) . '</td>';
    print '<td><code>' . dol_escape_htmltag((string) $f->name) . '</code></td>';
    print '<td>' . dol_escape_htmltag($langs->trans((string) $f->label)) . '</td>';
    print '<td>' . dol_escape_htmltag((string) $f->type) . (!empty($f->size) ? '(' . dol_escape_htmltag((string) $f->size) . ')' : '') . '</td>';
    print '<td class="center">' . (!empty($f->fieldrequired) ? $langs->trans('Yes') : '') . '</td>';
    print '<td>' . dol_escape_htmltag((string) ($f->langs ?? '')) . '</td>';
    print '<td class="small">' . dol_escape_htmltag((string) ($f->aiprompt ?? '')) . '</td>';
    print '</tr>';
}

print '</table>';
print '</div>';

llxFooter();
$db->close();
