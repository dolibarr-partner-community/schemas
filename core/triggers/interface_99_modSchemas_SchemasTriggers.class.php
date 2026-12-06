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
 * \file    core/triggers/interface_99_modSchemas_SchemasTriggers.class.php
 * \ingroup schemas
 * \brief   Persist linked schemas and schema field values on Dolibarr CREATE/MODIFY/DELETE triggers
 */

require_once DOL_DOCUMENT_ROOT . '/core/triggers/dolibarrtriggers.class.php';

/**
 * Trigger handler for module Schemas
 */
class InterfaceSchemasTriggers extends DolibarrTriggers
{
    /** @var DoliDB */
    protected $db;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        parent::__construct($db);

        $this->name        = preg_replace('/^Interface/i', '', get_class($this));
        $this->family      = 'technic';
        $this->description = 'Schemas triggers for linking and persisting schema values.';
        $this->version     = '1.0.0';
        $this->picto       = 'generic';
    }

    /**
     * Execute trigger for object lifecycle events
     *
     * @param  string       $action Trigger action
     * @param  CommonObject $object Dolibarr object
     * @param  User         $user   User
     * @param  Translate    $langs  Languages
     * @param  Conf         $conf   Configuration
     * @return int                  0 if ignored, >0 if OK, <0 if KO
     */
    public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf): int
    {
        if (!isModEnabled('schemas') || !($object instanceof CommonObject) || empty($object->id)) {
            return 0;
        }

        require_once __DIR__ . '/../../lib/schemas.lib.php';
        require_once __DIR__ . '/../../class/schema.class.php';
        require_once __DIR__ . '/../../class/schemavalue.class.php';

        if (!schemasIsObjectEnabled($object)) {
            return 0;
        }

        if (preg_match('/_CREATE$/', $action)) {
            $attachIds = GETPOST('schemas_attach_ids', 'array:int');
            if (is_array($attachIds) && !empty($attachIds)) {
                foreach ($attachIds as $schemaId) {
                    $schemaId = (int) $schemaId;
                    if ($schemaId <= 0) {
                        continue;
                    }
                    $schema = new Schema($this->db);
                    if ($schema->fetch($schemaId) > 0) {
                        $schema->linkToObject((string) $object->element, (int) $object->id);
                    }
                }
            }
            return 1;
        }

        if (preg_match('/_MODIFY$/', $action)) {
            $linked = Schema::fetchForObject($this->db, (string) $object->element, (int) $object->id, true);
            if (!empty($linked)) {
                $saver = new SchemaValue($this->db);
                foreach ($linked as $schema) {
                    $saver->saveFromPost($schema, (string) $object->element, (int) $object->id, $user);
                }
            }
            return 1;
        }

        if (preg_match('/_DELETE$/', $action)) {
            SchemaValue::deleteForObject($this->db, (string) $object->element, (int) $object->id);
            $sql  = 'DELETE FROM ' . MAIN_DB_PREFIX . 'element_element';
            $sql .= " WHERE ((sourcetype = '" . $this->db->escape((string) $object->element) . "' AND fk_source = " . ((int) $object->id) . " AND targettype = 'schemas')";
            $sql .= " OR (targettype = '" . $this->db->escape((string) $object->element) . "' AND fk_target = " . ((int) $object->id) . " AND sourcetype = 'schemas'))";
            $this->db->query($sql);
            return 1;
        }

        return 0;
    }
}
