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
