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
 * \file    class/actions_schemas.class.php
 * \ingroup schemas
 * \brief   Hook actions rendering and saving object schemas on Dolibarr cards
 */

require_once DOL_DOCUMENT_ROOT . '/core/class/commonhookactions.class.php';
require_once __DIR__ . '/../lib/schemas.lib.php';
require_once __DIR__ . '/schema.class.php';
require_once __DIR__ . '/schemavalue.class.php';

/**
 * Hooks for integrating schemas on any enabled Dolibarr object card
 */
class ActionsSchemas extends CommonHookActions
{
    /** @var DoliDB */
    public $db;

    /** @var string */
    public $error = '';

    /** @var string[] */
    public $errors = [];

    /** @var array<string, mixed> */
    public $results = [];

    /** @var string|null */
    public $resprints = '';

    /** @var int */
    public $priority = 50;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Check whether the current user has write permission on the target Dolibarr object
     *
     * @param  CommonObject $object Dolibarr object
     * @return bool
     */
    private function userCanWriteObject($object): bool
    {
        global $user;

        if (!is_object($object) || empty($object->element)) {
            return false;
        }

        $map = [
            'product'   => 'produit',
            'fichinter' => 'ficheinter',
            'project'   => 'projet',
        ];
        $permModule = $map[$object->element] ?? $object->element;

        return $user->hasRight($permModule, 'creer')
            || $user->hasRight($permModule, 'create')
            || $user->hasRight($permModule, 'write')
            || $user->hasRight('schemas', 'write');
    }

    /**
     * Handle schema attachment, detachment and inline field editing on Dolibarr cards
     *
     * @param  array<string, mixed> $parameters Hook metadata
     * @param  CommonObject         $object     Current object
     * @param  string               $action     Current action
     * @param  HookManager          $hookmanager Hook manager
     * @return int                              0 on pass-through, <0 on error
     */
    public function doActions(array $parameters, &$object, &$action, $hookmanager): int
    {
        global $langs, $user;

        if (!is_object($object) || empty($object->id) || !schemasIsObjectEnabled($object)) {
            return 0;
        }

        $canWrite = $this->userCanWriteObject($object);

        if ($action === 'schemas_attach' && $canWrite) {
            $schemaId = GETPOSTINT('schemas_attach_id');
            if ($schemaId > 0) {
                $schema = new Schema($this->db);
                if ($schema->fetch($schemaId) > 0 && $schema->linkToObject((string) $object->element, (int) $object->id) > 0) {
                    $langs->load('schemas@schemas');
                    setEventMessages($langs->trans('SchemaAttached'), []);
                    $tabUrl = dol_buildpath('/schemas/object_schemas.php', 1) . '?element=' . urlencode((string) $object->element) . '&id=' . ((int) $object->id) . '&schema_id=' . ((int) $schemaId);
                    header('Location: ' . $tabUrl);
                    exit;
                } elseif ($schema->error !== '') {
                    setEventMessages($schema->error, [], 'errors');
                }
            }
            header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id));
            exit;
        }

        if ($action === 'schemas_detach' && $canWrite) {
            $schemaId = GETPOSTINT('schema_id');
            if ($schemaId > 0) {
                $schema = new Schema($this->db);
                if ($schema->fetch($schemaId) > 0 && $schema->unlinkFromObject((string) $object->element, (int) $object->id) > 0) {
                    $langs->load('schemas@schemas');
                    setEventMessages($langs->trans('SchemaDetached'), []);
                } elseif ($schema->error !== '') {
                    setEventMessages($schema->error, [], 'errors');
                }
            }
            header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id));
            exit;
        }

        if ($action === 'update_schema_extra' && $canWrite) {
            if (GETPOST('cancel', 'alpha')) {
                $action = '';
                return 0;
            }
            $schemaId  = GETPOSTINT('schema_id');
            $attribute = GETPOST('attribute', 'aZ09');
            if ($schemaId > 0 && $attribute !== '') {
                $schema = new Schema($this->db);
                if ($schema->fetch($schemaId) > 0) {
                    $saver = new SchemaValue($this->db);
                    $res   = $saver->saveFromPost($schema, (string) $object->element, (int) $object->id, $user, $attribute);
                    if ($res < 0) {
                        setEventMessages($saver->error, $saver->errors, 'errors');
                        $action = 'edit_schema_extra';
                    } else {
                        header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id));
                        exit;
                    }
                }
            }
        }

        return 0;
    }

    /**
     * Render linked schemas and their fields inside Dolibarr object cards (create / edit / view)
     *
     * @param  array<string, mixed> $parameters Hook metadata
     * @param  CommonObject         $object     Current object
     * @param  string               $action     Current action
     * @param  HookManager          $hookmanager Hook manager
     * @return int                              0 so native extrafields also keep rendering
     */
    public function formObjectOptions(array $parameters, &$object, &$action, $hookmanager): int
    {
        global $form, $langs, $user;

        if (!is_object($object) || !schemasIsObjectEnabled($object)) {
            return 0;
        }

        // Only render inside main card contexts (avoid polluting search filter lines or unrelated templates)
        $context = (string) ($parameters['context'] ?? '');
        if ($context === '' || strpos($context, 'card') === false) {
            return 0;
        }

        if (!is_object($form)) {
            require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
            $form = new Form($this->db);
        }

        $langs->load('schemas@schemas');

        $canWrite    = $this->userCanWriteObject($object);
        $elementKeys = schemasGetObjectElementKeys($object);
        $allSchemas  = $this->fetchSchemasMatchingElement($elementKeys);
        $linked      = (!empty($object->id)) ? Schema::fetchForObject($this->db, (string) $object->element, (int) $object->id, true) : [];

        $out = '';

        // 1. Creation mode: selector to attach a schema directly at object creation
        if ($action === 'create') {
            if (!empty($allSchemas)) {
                $options = [];
                foreach ($allSchemas as $sid => $sObj) {
                    $options[$sid] = $sObj->label . (!empty($sObj->schema_kind) ? ' (' . $sObj->schema_kind . ')' : '');
                }
                $preselected = GETPOST('schemas_attach_ids', 'array:int');
                $out .= '<tr>';
                $out .= '<td class="titlefield">' . $form->textwithpicto($langs->trans('SchemasTypology'), $langs->trans('SchemasAttachOnCreateHelp')) . '</td>';
                $out .= '<td>' . $form->multiselectarray('schemas_attach_ids', $options, is_array($preselected) ? $preselected : [], 0, 0, 'minwidth300') . '</td>';
                $out .= '</tr>';
            }
            $this->resprints .= $out;
            return 0;
        }

        if (empty($object->id)) {
            return 0;
        }

        // 2. View mode: compact linked schemas badges (linking to their dedicated tabs) + attach form
        if ($action !== 'edit' && $action !== 'edit_extras' && $action !== 'edit_schema_extra') {
            $availableToAdd = [];
            foreach ($allSchemas as $sid => $sObj) {
                if (!isset($linked[$sid])) {
                    $availableToAdd[$sid] = $sObj->label . (!empty($sObj->schema_kind) ? ' (' . $sObj->schema_kind . ')' : '');
                }
            }

            if (!empty($linked) || ($canWrite && !empty($availableToAdd))) {
                $out .= '<tr class="schemas-linked-row">';
                $out .= '<td class="titlefield">' . $form->textwithpicto($langs->trans('SchemasTypologies'), $langs->trans('SchemasTypologiesHelp')) . '</td>';
                $out .= '<td' . (!empty($parameters['colspan']) ? $parameters['colspan'] : '') . '>';
                if (!empty($linked)) {
                    foreach ($linked as $sid => $sObj) {
                        $tabUrl = dol_buildpath('/schemas/object_schemas.php', 1) . '?element=' . urlencode((string) $object->element) . '&id=' . ((int) $object->id) . '&schema_id=' . ((int) $sid);
                        $out    .= '<span class="badge badge-status4 marginrightonly">';
                        $out    .= '<a href="' . $tabUrl . '" title="' . dol_escape_htmltag($langs->trans('SchemaOpenTab')) . '" style="color:inherit;">' . dol_escape_htmltag($sObj->label) . '</a>';
                        if ($canWrite) {
                            $detachUrl = $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&action=schemas_detach&token=' . newToken() . '&schema_id=' . ((int) $sid);
                            $out .= ' <a href="' . $detachUrl . '" title="' . dol_escape_htmltag($langs->trans('SchemaDetach')) . '" style="color:inherit;margin-left:4px;">&times;</a>';
                        }
                        $out .= '</span>';
                    }
                } else {
                    $out .= '<span class="opacitymedium">' . $langs->trans('SchemasNoneLinked') . '</span>';
                }

                if ($canWrite && !empty($availableToAdd)) {
                    $out .= ' <form method="POST" action="' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '" style="display:inline-block;margin-left:8px;">';
                    $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
                    $out .= '<input type="hidden" name="action" value="schemas_attach">';
                    $out .= $form->selectarray('schemas_attach_id', $availableToAdd, 0, 1, 0, 0, '', 0, 0, 0, '', 'minwidth200 maxwidth300');
                    $out .= ' <input type="submit" class="button smallpaddingimp" value="' . dol_escape_htmltag($langs->trans('SchemaAttachBtn')) . '">';
                    $out .= '</form>';
                }

                $out .= '</td>';
                $out .= '</tr>';
            }
        }

        $this->resprints .= $out;

        return 0;
    }

    /**
     * Inject one dedicated tab per linked schema into the object's Dolibarr tab header
     *
     * @param  array<string, mixed> $parameters Hook metadata (object, mode, head, filterorigmodule, type)
     * @param  CommonObject|null    $object     Current Dolibarr object
     * @param  string               $action     Current action
     * @param  HookManager          $hookmanager Hook manager
     * @return int                              0 on pass-through
     */
    public function completeTabsHead(array $parameters, &$object, &$action, $hookmanager): int
    {
        if (($parameters['mode'] ?? '') !== 'add') {
            return 0;
        }

        $filter = (string) ($parameters['filterorigmodule'] ?? '');
        if ($filter !== '' && $filter !== 'external') {
            return 0;
        }

        if (!is_object($object) || empty($object->id) || !schemasIsObjectEnabled($object)) {
            return 0;
        }

        $desc = schemasGetElementDescriptor((string) $object->element);
        if ($desc === null || (string) ($parameters['type'] ?? '') !== $desc['tab_type']) {
            return 0;
        }

        $linked = Schema::fetchForObject($this->db, (string) $object->element, (int) $object->id, true);
        if (empty($linked)) {
            return 0;
        }

        $existingKeys = [];
        foreach ((array) ($parameters['head'] ?? []) as $tab) {
            if (isset($tab[2])) {
                $existingKeys[(string) $tab[2]] = true;
            }
        }

        $valuesBySchema = SchemaValue::fetchForObject($this->db, (string) $object->element, (int) $object->id);
        $maxTabLen      = max(10, getDolGlobalInt('SCHEMAS_TAB_LABEL_MAXLEN', 20));

        foreach ($linked as $sid => $schema) {
            $tabKey = 'schema_' . ((int) $sid);
            if (isset($existingKeys[$tabKey])) {
                continue;
            }

            $progress = schemasCountProgress($schema, $valuesBySchema[$sid] ?? []);
            $shortLbl = dol_trunc((string) $schema->label, $maxTabLen);
            $label    = dol_escape_htmltag($shortLbl);
            if ($progress['total'] > 0) {
                $label .= '<span class="badge marginleftonlyshort" title="' . dol_escape_htmltag((string) $schema->label) . '">' . $progress['filled'] . '/' . $progress['total'] . '</span>';
            }

            $url = dol_buildpath('/schemas/object_schemas.php', 1)
                . '?element=' . urlencode((string) $object->element)
                . '&id=' . ((int) $object->id)
                . '&schema_id=' . ((int) $sid);

            $this->results[] = [
                0 => $url,
                1 => $label,
                2 => $tabKey,
            ];
        }

        return 0;
    }

    /**
     * Fetch active schemas compatible with the given Dolibarr element keys
     *
     * @param  string[] $elementKeys Ordered element keys (e.g. ['service', 'product'])
     * @return Schema[]
     */
    private function fetchSchemasMatchingElement(array $elementKeys): array
    {
        $helper = new Schema($this->db);
        $all    = $helper->fetchAll('ASC', 'label', 0, 0, ['active' => 1]);
        if (!is_array($all)) {
            return [];
        }

        $out = [];
        foreach ($all as $sid => $schema) {
            $kind = trim((string) $schema->schema_kind);
            if ($kind === '' || in_array($kind, $elementKeys, true)) {
                $out[$sid] = $schema;
            }
        }

        return $out;
    }
}
