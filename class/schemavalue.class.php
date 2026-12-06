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
 * \file    class/schemavalue.class.php
 * \ingroup schemas
 * \brief   Storage and retrieval of schema field values in llx_schemas_value
 */

require_once __DIR__ . '/schema.class.php';

/**
 * Persists and loads schema field values in normalized rows (llx_schemas_value)
 */
class SchemaValue
{
    /** @var DoliDB */
    public $db;

    /** @var string */
    public $error = '';

    /** @var string[] */
    public $errors = [];

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db = $db;
    }

    /**
     * Fetch all values of an object grouped by schema ID, or for a single schema ID
     *
     * @param  DoliDB $db          Database handler
     * @param  string $elementType Object element type (e.g. 'product')
     * @param  int    $objectId    Object rowid
     * @param  int    $schemaId    Optional schema filter (>0 returns [field_name => value])
     * @return array<int|string, mixed>
     */
    public static function fetchForObject(DoliDB $db, string $elementType, int $objectId, int $schemaId = 0): array
    {
        global $conf;

        if ($elementType === '' || $objectId <= 0) {
            return [];
        }

        $sql  = 'SELECT fk_schema, field_name, value_text FROM ' . MAIN_DB_PREFIX . 'schemas_value';
        $sql .= ' WHERE entity IN (' . getEntity('schemas') . ')';
        $sql .= " AND element_type = '" . $db->escape($elementType) . "'";
        $sql .= ' AND fk_object = ' . ((int) $objectId);
        if ($schemaId > 0) {
            $sql .= ' AND fk_schema = ' . ((int) $schemaId);
        }

        $resql = $db->query($sql);
        if (!$resql) {
            return [];
        }

        $out = [];
        while ($obj = $db->fetch_object($resql)) {
            if ($schemaId > 0) {
                $out[(string) $obj->field_name] = $obj->value_text;
            } else {
                $out[(int) $obj->fk_schema][(string) $obj->field_name] = $obj->value_text;
            }
        }
        $db->free($resql);

        return $out;
    }

    /**
     * Fetch flattened ['options_<field_name>' => value] across all schemas linked to an object
     *
     * @param  DoliDB $db          Database handler
     * @param  string $elementType Object element type
     * @param  int    $objectId    Object rowid
     * @return array<string, mixed>
     */
    public static function fetchFlatOptionsForObject(DoliDB $db, string $elementType, int $objectId): array
    {
        $grouped = self::fetchForObject($db, $elementType, $objectId);
        $flat    = [];

        foreach ($grouped as $fields) {
            if (!is_array($fields)) {
                continue;
            }
            foreach ($fields as $name => $val) {
                $flat['options_' . $name] = $val;
            }
        }

        return $flat;
    }

    /**
     * Save a single schema field value for an object (portable insert/update)
     *
     * @param  int         $schemaId    Schema rowid
     * @param  string      $elementType Object element type
     * @param  int         $objectId    Object rowid
     * @param  string      $fieldName   Schema field name
     * @param  mixed       $value       Raw or scalar value (arrays serialized as CSV like Dolibarr extrafields)
     * @param  User        $user        Actor user
     * @return int                      1 if OK, <0 on error
     */
    public function saveValue(int $schemaId, string $elementType, int $objectId, string $fieldName, $value, User $user): int
    {
        global $conf;

        if ($schemaId <= 0 || $elementType === '' || $objectId <= 0 || $fieldName === '') {
            return -1;
        }

        if (is_array($value)) {
            $valueStr = implode(',', array_map('strval', $value));
        } elseif ($value === null) {
            $valueStr = null;
        } else {
            $valueStr = (string) $value;
        }

        $entity = (int) $conf->entity;
        $now    = dol_now();

        $sqlSel  = 'SELECT rowid FROM ' . MAIN_DB_PREFIX . 'schemas_value';
        $sqlSel .= ' WHERE entity = ' . $entity;
        $sqlSel .= ' AND fk_schema = ' . ((int) $schemaId);
        $sqlSel .= " AND element_type = '" . $this->db->escape($elementType) . "'";
        $sqlSel .= ' AND fk_object = ' . ((int) $objectId);
        $sqlSel .= " AND field_name = '" . $this->db->escape($fieldName) . "'";

        $resSel = $this->db->query($sqlSel);
        if (!$resSel) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        $existing = $this->db->fetch_object($resSel);
        $this->db->free($resSel);

        $valSql = ($valueStr === null) ? 'NULL' : "'" . $this->db->escape($valueStr) . "'";

        if ($existing) {
            $sql  = 'UPDATE ' . MAIN_DB_PREFIX . 'schemas_value SET';
            $sql .= ' value_text = ' . $valSql . ',';
            $sql .= ' fk_user_modif = ' . ((int) $user->id);
            $sql .= ' WHERE rowid = ' . ((int) $existing->rowid);
        } else {
            $sql  = 'INSERT INTO ' . MAIN_DB_PREFIX . 'schemas_value (entity, fk_schema, element_type, fk_object, field_name, value_text, date_creation, fk_user_creat)';
            $sql .= ' VALUES (' . $entity . ', ' . ((int) $schemaId) . ", '" . $this->db->escape($elementType) . "', " . ((int) $objectId) . ", '" . $this->db->escape($fieldName) . "', " . $valSql . ", '" . $this->db->idate($now) . "', " . ((int) $user->id) . ')';
        }

        if (!$this->db->query($sql)) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        return 1;
    }

    /**
     * Save multiple field values from POST using Dolibarr's native ExtraFields::setOptionalsFromPost()
     *
     * Inputs are expected with prefix "schema_<schemaId>_options_<field>" (so multiple schemas and native
     * extrafields on the same card never collide).
     *
     * @param  Schema $schema      Schema object
     * @param  string $elementType Object element type
     * @param  int    $objectId    Object rowid
     * @param  User   $user        Actor user
     * @param  string $onlyField   Specific field name (for inline edit) or '' for all fields of this schema
     * @return int                 >=0 number of saved fields, <0 on validation/DB error
     */
    public function saveFromPost(Schema $schema, string $elementType, int $objectId, User $user, string $onlyField = ''): int
    {
        if (empty($schema->id) || $elementType === '' || $objectId <= 0) {
            return -1;
        }

        $objectKey = $schema->getExtraFieldsObjectKey();
        $ef        = $schema->buildExtraFieldsObject($objectKey);
        $labels    = $ef->attributes[$objectKey]['label'] ?? [];
        if (empty($labels)) {
            return 0;
        }

        $tmpObj                = new stdClass();
        $tmpObj->id            = $objectId;
        $tmpObj->table_element = $objectKey;
        $tmpObj->array_options = [];

        $prefix       = 'schema_' . ((int) $schema->id) . '_options_';
        $savedPost    = $_POST;
        $savedGet     = $_GET;
        $hasAnyPosted = false;

        try {
            foreach ($labels as $fieldName => $unusedLabel) {
                if ($onlyField !== '' && $fieldName !== $onlyField) {
                    continue;
                }
                // Copy prefixed POST/GET keys (including date/datetime suffixes like month/day/year/hour/min/sec) to standard options_<field>
                foreach (['', 'month', 'day', 'year', 'hour', 'min', 'sec'] as $suffix) {
                    $prefixedKey = $prefix . $fieldName . $suffix;
                    $stdKey      = 'options_' . $fieldName . $suffix;
                    if (array_key_exists($prefixedKey, $savedPost)) {
                        $_POST[$stdKey] = $savedPost[$prefixedKey];
                        $hasAnyPosted   = true;
                    } elseif (array_key_exists($prefixedKey, $savedGet)) {
                        $_GET[$stdKey] = $savedGet[$prefixedKey];
                        $hasAnyPosted  = true;
                    } else {
                        unset($_POST[$stdKey], $_GET[$stdKey]);
                    }
                }
            }

            if (!$hasAnyPosted && $onlyField === '') {
                return 0;
            }

            $ret = $ef->setOptionalsFromPost(null, $tmpObj, $onlyField);
            if ($ret < 0) {
                $this->error  = $ef->error;
                $this->errors = $ef->errors;
                return -1;
            }
        } finally {
            $_POST = $savedPost;
            $_GET  = $savedGet;
        }

        $savedCount = 0;
        foreach ($tmpObj->array_options as $optKey => $optValue) {
            $fieldName = preg_replace('/^options_/', '', (string) $optKey);
            if ($onlyField !== '' && $fieldName !== $onlyField) {
                continue;
            }
            if ($this->saveValue((int) $schema->id, $elementType, $objectId, (string) $fieldName, $optValue, $user) < 0) {
                return -1;
            }
            $savedCount++;
        }

        return $savedCount;
    }

    /**
     * Delete all schema values of an object (when deleting the object)
     *
     * @param  DoliDB $db          Database handler
     * @param  string $elementType Object element type
     * @param  int    $objectId    Object rowid
     * @param  int    $schemaId    Optional specific schema
     * @return int                 >0 if OK, <0 on error
     */
    public static function deleteForObject(DoliDB $db, string $elementType, int $objectId, int $schemaId = 0): int
    {
        if ($elementType === '' || $objectId <= 0) {
            return 0;
        }

        $sql  = 'DELETE FROM ' . MAIN_DB_PREFIX . 'schemas_value';
        $sql .= " WHERE element_type = '" . $db->escape($elementType) . "'";
        $sql .= ' AND fk_object = ' . ((int) $objectId);
        if ($schemaId > 0) {
            $sql .= ' AND fk_schema = ' . ((int) $schemaId);
        }

        return $db->query($sql) ? 1 : -1;
    }
}
