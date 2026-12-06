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
 * \file    lib/schemas.lib.php
 * \ingroup schemas
 * \brief   Library files with common functions for Schemas
 */

/**
 * Prepare admin pages header
 *
 * @return array<int, array<int, string>> Array of tabs
 */
function schemasAdminPrepareHead(): array
{
    global $langs;

    $langs->load('schemas@schemas');

    $h    = 0;
    $head = [];

    $head[$h][0] = dol_buildpath('/schemas/admin/setup.php', 1);
    $head[$h][1] = $langs->trans('Settings');
    $head[$h][2] = 'settings';
    $h++;

    $head[$h][0] = dol_buildpath('/schemas/admin/about.php', 1);
    $head[$h][1] = $langs->trans('About');
    $head[$h][2] = 'about';
    $h++;

    return $head;
}

/**
 * Prepare tabs for a Schema card
 *
 * @param  Schema $object Schema object
 * @return array<int, array<int, string>> Array of tabs
 */
function schemasPrepareHead($object): array
{
    global $langs;

    $langs->load('schemas@schemas');

    $h    = 0;
    $head = [];

    $head[$h][0] = dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . ((int) $object->id);
    $head[$h][1] = $langs->trans('Card');
    $head[$h][2] = 'card';
    $h++;

    return $head;
}

/**
 * Dolibarr object elements eligible to carry schemas
 *
 * @return array<string, array{label: string, card_context: string}>
 */
function schemasGetSupportedElements(): array
{
    return [
        'product'   => ['label' => 'ProductOrService', 'card_context' => 'productcard'],
        'service'   => ['label' => 'Service',          'card_context' => 'productcard'],
        'societe'   => ['label' => 'ThirdParty',       'card_context' => 'thirdpartycard'],
        'contrat'   => ['label' => 'Contract',         'card_context' => 'contractcard'],
        'propal'    => ['label' => 'Proposal',         'card_context' => 'propalcard'],
        'commande'  => ['label' => 'Order',            'card_context' => 'ordercard'],
        'facture'   => ['label' => 'Invoice',          'card_context' => 'invoicecard'],
        'fichinter' => ['label' => 'Intervention',     'card_context' => 'interventioncard'],
        'project'   => ['label' => 'Project',          'card_context' => 'projectcard'],
    ];
}

/**
 * List of object element keys currently enabled for schemas on cards
 *
 * @return string[]
 */
function schemasGetEnabledElements(): array
{
    $raw = trim(getDolGlobalString('SCHEMAS_ENABLED_ELEMENTS', 'product,service'));
    if ($raw === '') {
        return ['product', 'service'];
    }

    $parts = array_filter(array_map('trim', explode(',', $raw)));
    $supported = array_keys(schemasGetSupportedElements());

    return array_values(array_intersect($parts, $supported));
}

/**
 * Resolve the effective schema element key for a Dolibarr CommonObject.
 *
 * Products with type == 1 are resolved as 'service' when 'service' is enabled
 * while keeping 'product' compatibility for links created against Product::$element.
 *
 * @param  CommonObject $object Dolibarr object
 * @return string[]             Ordered element keys matching this object (most specific first)
 */
function schemasGetObjectElementKeys($object): array
{
    if (!is_object($object) || empty($object->element)) {
        return [];
    }

    $keys = [(string) $object->element];
    if ($object->element === 'product' && isset($object->type) && (int) $object->type === 1) {
        array_unshift($keys, 'service');
    }

    return array_values(array_unique($keys));
}

/**
 * Check whether schemas hooks apply to the given object in the current setup
 *
 * @param  CommonObject $object Dolibarr object
 * @return bool
 */
function schemasIsObjectEnabled($object): bool
{
    $enabled = schemasGetEnabledElements();
    foreach (schemasGetObjectElementKeys($object) as $key) {
        if (in_array($key, $enabled, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Descriptors to load any supported Dolibarr object and render its native header & tabs
 *
 * @return array<string, array<string, mixed>>
 */
function schemasGetElementDescriptors(): array
{
    return [
        'product' => [
            'class_file' => '/product/class/product.class.php',
            'class_name' => 'Product',
            'lib_file'   => '/core/lib/product.lib.php',
            'head_func'  => 'product_prepare_head',
            'tab_type'   => 'product',
            'card_url'   => '/product/card.php',
            'list_url'   => '/product/list.php?restore_lastsearch_values=1',
            'picto'      => 'product',
            'langfiles'  => ['products'],
            'perm_mod'   => 'produit',
        ],
        'societe' => [
            'class_file' => '/societe/class/societe.class.php',
            'class_name' => 'Societe',
            'lib_file'   => '/core/lib/company.lib.php',
            'head_func'  => 'societe_prepare_head',
            'tab_type'   => 'thirdparty',
            'card_url'   => '/societe/card.php',
            'list_url'   => '/societe/list.php?restore_lastsearch_values=1',
            'picto'      => 'company',
            'langfiles'  => ['companies'],
            'perm_mod'   => 'societe',
        ],
        'contrat' => [
            'class_file' => '/contrat/class/contrat.class.php',
            'class_name' => 'Contrat',
            'lib_file'   => '/core/lib/contract.lib.php',
            'head_func'  => 'contract_prepare_head',
            'tab_type'   => 'contract',
            'card_url'   => '/contrat/card.php',
            'list_url'   => '/contrat/list.php?restore_lastsearch_values=1',
            'picto'      => 'contract',
            'langfiles'  => ['contracts'],
            'perm_mod'   => 'contrat',
        ],
        'propal' => [
            'class_file' => '/comm/propal/class/propal.class.php',
            'class_name' => 'Propal',
            'lib_file'   => '/core/lib/propal.lib.php',
            'head_func'  => 'propal_prepare_head',
            'tab_type'   => 'propal',
            'card_url'   => '/comm/propal/card.php',
            'list_url'   => '/comm/propal/list.php?restore_lastsearch_values=1',
            'picto'      => 'propal',
            'langfiles'  => ['propal'],
            'perm_mod'   => 'propal',
        ],
        'commande' => [
            'class_file' => '/commande/class/commande.class.php',
            'class_name' => 'Commande',
            'lib_file'   => '/core/lib/order.lib.php',
            'head_func'  => 'commande_prepare_head',
            'tab_type'   => 'order',
            'card_url'   => '/commande/card.php',
            'list_url'   => '/commande/list.php?restore_lastsearch_values=1',
            'picto'      => 'order',
            'langfiles'  => ['orders'],
            'perm_mod'   => 'commande',
        ],
        'facture' => [
            'class_file' => '/compta/facture/class/facture.class.php',
            'class_name' => 'Facture',
            'lib_file'   => '/core/lib/invoice.lib.php',
            'head_func'  => 'facture_prepare_head',
            'tab_type'   => 'invoice',
            'card_url'   => '/compta/facture/card.php',
            'list_url'   => '/compta/facture/list.php?restore_lastsearch_values=1',
            'picto'      => 'bill',
            'langfiles'  => ['bills'],
            'perm_mod'   => 'facture',
        ],
        'fichinter' => [
            'class_file' => '/fichinter/class/fichinter.class.php',
            'class_name' => 'Fichinter',
            'lib_file'   => '/core/lib/fichinter.lib.php',
            'head_func'  => 'fichinter_prepare_head',
            'tab_type'   => 'intervention',
            'card_url'   => '/fichinter/card.php',
            'list_url'   => '/fichinter/list.php?restore_lastsearch_values=1',
            'picto'      => 'intervention',
            'langfiles'  => ['interventions'],
            'perm_mod'   => 'ficheinter',
        ],
        'project' => [
            'class_file' => '/projet/class/project.class.php',
            'class_name' => 'Project',
            'lib_file'   => '/core/lib/project.lib.php',
            'head_func'  => 'project_prepare_head',
            'tab_type'   => 'project',
            'card_url'   => '/projet/card.php',
            'list_url'   => '/projet/list.php?restore_lastsearch_values=1',
            'picto'      => 'project',
            'langfiles'  => ['projects'],
            'perm_mod'   => 'projet',
        ],
    ];
}

/**
 * Resolve descriptor for an object element ('service' aliases 'product')
 *
 * @param  string $element Element key
 * @return array<string, mixed>|null
 */
function schemasGetElementDescriptor(string $element): ?array
{
    $descriptors = schemasGetElementDescriptors();
    if ($element === 'service') {
        $element = 'product';
    }

    return $descriptors[$element] ?? null;
}

/**
 * Count total non-separator fields and filled values for a schema on an object
 *
 * @param  Schema               $schema Schema object
 * @param  array<string, mixed> $values Stored values [field_name => value]
 * @return array{total: int, filled: int}
 */
function schemasCountProgress(Schema $schema, array $values): array
{
    $fields = $schema->fetchFields();
    $total  = 0;
    $filled = 0;

    foreach ($fields as $field) {
        if ($field->type === 'separate') {
            continue;
        }
        $total++;
        $val = (string) ($values[$field->name] ?? '');
        if (trim(dol_string_nohtmltag($val)) !== '') {
            $filled++;
        }
    }

    return ['total' => $total, 'filled' => $filled];
}

/**
 * Render HTML table rows for all visible fields of a schema on a Dolibarr object
 *
 * @param  Schema               $schema        Schema object
 * @param  CommonObject         $object        Target Dolibarr object
 * @param  array<string, mixed> $values        Stored values [field_name => value_text]
 * @param  string               $action        Current action ('', 'edit', 'edit_schema_extra')
 * @param  bool                 $canWrite      User edit permission
 * @param  string               $selfUrl       Base URL for inline edit links/forms
 * @param  string               $editAttr      Field name currently edited inline
 * @return string
 */
function schemasRenderSchemaRows(Schema $schema, $object, array $values, string $action, bool $canWrite, string $selfUrl, string $editAttr = ''): string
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

    $isEditingFullTab = ($action === 'edit' && $canWrite);
    $isDraft          = ((isset($object->statut) && (int) $object->statut === 0) || (isset($object->status) && (int) $object->status === 0));
    $out              = '';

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

        $isEditingThisInline = ($action === 'edit_schema_extra' && $canWrite && $editAttr === $key);
        $alwaysEditable      = !empty($ef->attributes[$objectKey]['alwayseditable'][$key]);
        $canEditField        = $canWrite && ($isDraft || $alwaysEditable) && empty($ef->attributes[$objectKey]['computed'][$key]);

        $out .= '<tr class="oddeven">';
        $out .= '<td class="titlefieldmiddle"><table class="nobordernopadding centpercent"><tr>';
        $out .= '<td' . ($isEditingFullTab && !empty($ef->attributes[$objectKey]['required'][$key]) ? ' class="fieldrequired"' : '') . '>';
        $labelText = $langs->trans((string) $labelKey);
        $helpKey   = (string) ($ef->attributes[$objectKey]['help'][$key] ?? '');
        $out .= ($helpKey !== '') ? $form->textwithpicto($labelText, $langs->trans($helpKey)) : $labelText;
        $out .= '</td>';

        if ($canEditField && !$isEditingFullTab && !$isEditingThisInline) {
            $sep     = (strpos($selfUrl, '?') !== false) ? '&' : '?';
            $editUrl = $selfUrl . $sep . 'action=edit_schema_extra&token=' . newToken() . '&attribute=' . urlencode($key);
            $out    .= '<td class="right"><a class="reposition editfielda" href="' . $editUrl . '">' . img_edit() . '</a></td>';
        }
        $out .= '</tr></table></td>';

        $out .= '<td class="valuefield wordbreakimp">';
        if ($isEditingFullTab && $canEditField) {
            $postedVal = GETPOSTISSET($prefix . $key) ? GETPOST($prefix . $key, 'restricthtml') : $value;
            $out .= $ef->showInputField($key, $postedVal, '', '', $prefix, '', $tmpObj, $objectKey);
        } elseif ($isEditingThisInline) {
            $out .= '<form enctype="multipart/form-data" action="' . dol_escape_htmltag($selfUrl) . '" method="post" name="formschemaextra">';
            $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
            $out .= '<input type="hidden" name="action" value="update_schema_extra">';
            $out .= '<input type="hidden" name="attribute" value="' . dol_escape_htmltag($key) . '">';
            $out .= $ef->showInputField($key, $value, '', '', $prefix, '', $tmpObj, $objectKey);
            $out .= ' <input type="submit" class="button smallpaddingimp" value="' . dol_escape_htmltag($langs->trans('Modify')) . '">';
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
