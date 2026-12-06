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

        // 2. View mode: linked schemas badges + attach form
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
                        $cardUrl = dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . ((int) $sid);
                        $out    .= '<span class="badge badge-status4 marginrightonly">';
                        $out    .= '<a href="' . $cardUrl . '" style="color:inherit;">' . dol_escape_htmltag($sObj->label) . '</a>';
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

        // 3. Render fields of each linked schema
        if (!empty($linked)) {
            $valuesBySchema = SchemaValue::fetchForObject($this->db, (string) $object->element, (int) $object->id);
            $editSchemaId   = GETPOSTINT('schema_id');
            $editAttr       = GETPOST('attribute', 'aZ09');

            foreach ($linked as $sid => $schema) {
                $out .= $this->renderSchemaSection($schema, $object, $action, $valuesBySchema[$sid] ?? [], $canWrite, $editSchemaId, $editAttr, (string) ($parameters['colspan'] ?? ''));
            }
        }

        $this->resprints .= $out;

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

    /**
     * Render all fields of one linked schema as Dolibarr table rows
     *
     * @param  Schema               $schema       Schema object
     * @param  CommonObject         $object       Target Dolibarr object
     * @param  string               $action       Current card action
     * @param  array<string, mixed> $values       Stored values [field_name => value_text]
     * @param  bool                 $canWrite     User edit permission
     * @param  int                  $editSchemaId Schema id currently edited inline
     * @param  string               $editAttr     Field name currently edited inline
     * @param  string               $colspanAttr  Optional colspan attribute string
     * @return string
     */
    private function renderSchemaSection(Schema $schema, $object, string $action, array $values, bool $canWrite, int $editSchemaId, string $editAttr, string $colspanAttr): string
    {
        global $form, $langs;

        $objectKey = $schema->getExtraFieldsObjectKey();
        $ef        = $schema->buildExtraFieldsObject($objectKey);
        $labels    = $ef->attributes[$objectKey]['label'] ?? [];
        if (empty($labels)) {
            return '';
        }

        $prefix = 'schema_' . ((int) $schema->id) . '_options_';
        $tmpObj = dol_clone($object, 1);
        $tmpObj->table_element = $objectKey;
        $tmpObj->array_options = [];
        foreach ($values as $fname => $fval) {
            $tmpObj->array_options['options_' . $fname] = $fval;
        }

        $out  = '<tr class="liste_titre">';
        $out .= '<td colspan="2">';
        $out .= '<span class="fas fa-cubes paddingright opacitymedium"></span>';
        $out .= '<strong>' . dol_escape_htmltag($schema->label) . '</strong>';
        if (!empty($schema->description)) {
            $out .= ' <span class="opacitymedium small"> — ' . dol_escape_htmltag(dol_trunc($schema->description, 120)) . '</span>';
        }
        $out .= '</td>';
        $out .= '</tr>';

        foreach ($labels as $key => $labelKey) {
            $enabled = (int) dol_eval((string) ($ef->attributes[$objectKey]['enabled'][$key] ?? '1'), 1, 1, '2');
            $listVis = (int) dol_eval((string) ($ef->attributes[$objectKey]['list'][$key] ?? '1'), 1, 1, '2');
            if ($enabled <= 0 || $listVis === 0 || abs($listVis) === 2) {
                continue;
            }

            $langFile = (string) ($ef->attributes[$objectKey]['langfile'][$key] ?? '');
            if ($langFile !== '') {
                $langs->load($langFile);
            }

            $type  = (string) ($ef->attributes[$objectKey]['type'][$key] ?? 'varchar');
            $value = $values[$key] ?? '';

            if ($type === 'separate') {
                $out .= '<tr class="liste_titre schemas-separator-row"><td colspan="2" class="opacitymedium"><strong>' . dol_escape_htmltag($langs->trans((string) $labelKey)) . '</strong></td></tr>';
                continue;
            }

            $isEditingThisInline = ($action === 'edit_schema_extra' && $canWrite && $editSchemaId === (int) $schema->id && $editAttr === $key);
            $isEditingFullCard   = ($action === 'edit' && $canWrite);
            $alwaysEditable      = !empty($ef->attributes[$objectKey]['alwayseditable'][$key]);
            $isDraft             = ((isset($object->statut) && (int) $object->statut === 0) || (isset($object->status) && (int) $object->status === 0));
            $canEditField        = $canWrite && ($isDraft || $alwaysEditable) && empty($ef->attributes[$objectKey]['computed'][$key]);

            $out .= '<tr class="oddeven">';
            $out .= '<td><table class="nobordernopadding centpercent"><tr>';
            $out .= '<td' . ($isEditingFullCard && !empty($ef->attributes[$objectKey]['required'][$key]) ? ' class="fieldrequired"' : '') . '>';
            $labelText = $langs->trans((string) $labelKey);
            $helpKey   = (string) ($ef->attributes[$objectKey]['help'][$key] ?? '');
            if ($helpKey !== '') {
                $out .= $form->textwithpicto($labelText, $langs->trans($helpKey));
            } else {
                $out .= $labelText;
            }
            $out .= '</td>';

            if ($canEditField && !$isEditingFullCard && !$isEditingThisInline) {
                $editUrl = $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&action=edit_schema_extra&token=' . newToken() . '&schema_id=' . ((int) $schema->id) . '&attribute=' . urlencode($key);
                $out .= '<td class="right"><a class="reposition editfielda" href="' . $editUrl . '">' . img_edit() . '</a></td>';
            }
            $out .= '</tr></table></td>';

            $out .= '<td class="valuefield wordbreakimp"' . ($colspanAttr !== '' ? ' ' . trim($colspanAttr) : '') . '>';
            if ($isEditingFullCard) {
                $postedVal = GETPOSTISSET($prefix . $key) ? GETPOST($prefix . $key, 'restricthtml') : $value;
                $out .= $ef->showInputField($key, $postedVal, '', '', $prefix, '', $tmpObj, $objectKey);
            } elseif ($isEditingThisInline) {
                $out .= '<form enctype="multipart/form-data" action="' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '" method="post" name="formschemaextra">';
                $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
                $out .= '<input type="hidden" name="action" value="update_schema_extra">';
                $out .= '<input type="hidden" name="schema_id" value="' . ((int) $schema->id) . '">';
                $out .= '<input type="hidden" name="attribute" value="' . dol_escape_htmltag($key) . '">';
                $out .= $ef->showInputField($key, $value, '', '', $prefix, '', $tmpObj, $objectKey);
                $out .= '<input type="submit" class="button smallpaddingimp" value="' . dol_escape_htmltag($langs->trans('Modify')) . '">';
                $out .= ' <input type="submit" class="button button-cancel smallpaddingimp" name="cancel" value="' . dol_escape_htmltag($langs->trans('Cancel')) . '">';
                $out .= '</form>';
            } else {
                $out .= $ef->showOutputField($key, $value, '', $objectKey, null, $tmpObj);
            }
            $out .= '</td>';
            $out .= '</tr>';
        }

        return $out;
    }
}
