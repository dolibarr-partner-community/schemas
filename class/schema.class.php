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
 * \file    class/schema.class.php
 * \ingroup schemas
 * \brief   CRUD class for Dolibarr object schemas (llx_schemas / llx_extrafields_schemas)
 */

require_once DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';

/**
 * Schema object mapped to core tables llx_schemas and llx_extrafields_schemas
 */
class Schema extends CommonObject
{
    /** @var string ID of module */
    public $module = 'schemas';

    /** @var string ID to identify managed object */
    public $element = 'schemas';

    /** @var string Name of table without prefix */
    public $table_element = 'schemas';

    /** @var int Multientity managed */
    public $ismultientitymanaged = 1;

    /** @var int Supports extrafields */
    public $isextrafieldmanaged = 0;

    /** @var string Picto */
    public $picto = 'generic';

    const STATUS_DISABLED = 0;
    const STATUS_ACTIVE   = 1;

    /** @var string */
    public $uuid = '';

    /** @var string */
    public $name = '';

    /** @var string */
    public $label = '';

    /** @var string|null */
    public $schema_kind = null;

    /** @var string */
    public $description = '';

    /** @var string|null */
    public $composed_of = null;

    /** @var string */
    public $json_schema = '';

    /** @var int */
    public $active = 1;

    /** @var int|string */
    public $date_creation = '';

    /** @var int|null */
    public $fk_user_creat = null;

    /** @var int|null */
    public $fk_user_modif = null;

    /**
     * @var array<string, array<string, mixed>> Fields metadata
     */
    public $fields = [
        'rowid'         => ['type' => 'integer', 'label' => 'TechnicalID', 'enabled' => '1', 'position' => 1, 'notnull' => 1, 'visible' => 0, 'noteditable' => 1, 'index' => 1],
        'uuid'          => ['type' => 'varchar(64)', 'label' => 'SchemaUUID', 'enabled' => '1', 'position' => 10, 'notnull' => 1, 'visible' => 1, 'index' => 1],
        'name'          => ['type' => 'varchar(64)', 'label' => 'SchemaTechnicalName', 'enabled' => '1', 'position' => 20, 'notnull' => 1, 'visible' => 1, 'index' => 1],
        'label'         => ['type' => 'varchar(255)', 'label' => 'Label', 'enabled' => '1', 'position' => 30, 'notnull' => 1, 'visible' => 1, 'searchall' => 1, 'css' => 'minwidth300'],
        'schema_kind'   => ['type' => 'varchar(32)', 'label' => 'SchemaKind', 'enabled' => '1', 'position' => 40, 'notnull' => 0, 'visible' => 1],
        'description'   => ['type' => 'text', 'label' => 'Description', 'enabled' => '1', 'position' => 50, 'notnull' => 0, 'visible' => 3],
        'active'        => ['type' => 'integer', 'label' => 'Status', 'enabled' => '1', 'position' => 100, 'notnull' => 1, 'visible' => 1, 'default' => '1', 'arrayofkeyval' => ['0' => 'Disabled', '1' => 'Enabled']],
        'date_creation' => ['type' => 'datetime', 'label' => 'DateCreation', 'enabled' => '1', 'position' => 500, 'notnull' => 1, 'visible' => -2],
        'tms'           => ['type' => 'timestamp', 'label' => 'DateModification', 'enabled' => '1', 'position' => 501, 'notnull' => 0, 'visible' => -2],
        'fk_user_creat' => ['type' => 'integer:User:user/class/user.class.php', 'label' => 'UserAuthor', 'enabled' => '1', 'position' => 510, 'notnull' => 0, 'visible' => -2],
        'fk_user_modif' => ['type' => 'integer:User:user/class/user.class.php', 'label' => 'UserModif', 'enabled' => '1', 'position' => 511, 'notnull' => 0, 'visible' => -2],
        'entity'        => ['type' => 'integer', 'label' => 'Entity', 'enabled' => '1', 'position' => 20, 'notnull' => 1, 'visible' => 0, 'default' => '1'],
    ];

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
     * Fetch a schema by rowid or technical name
     *
     * @param  int         $id            Schema rowid
     * @param  string|null $ref           Technical name
     * @param  string      $morewhere     Optional SQL filter
     * @param  int         $noextrafields Unused
     * @return int                        >0 if OK, 0 if not found, <0 on error
     */
    public function fetch($id, $ref = null, $morewhere = '', $noextrafields = 0): int
    {
        global $conf;

        $sql  = 'SELECT rowid, uuid, name, label, schema_kind, description, composed_of, json_schema, active, date_creation, tms, fk_user_creat, fk_user_modif, entity';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'schemas';
        $sql .= ' WHERE entity IN (' . getEntity('schemas') . ')';
        if ((int) $id > 0) {
            $sql .= ' AND rowid = ' . ((int) $id);
        } elseif ($ref !== null && $ref !== '') {
            $sql .= " AND name = '" . $this->db->escape($ref) . "'";
        } else {
            return 0;
        }
        if ($morewhere !== '') {
            $sql .= $morewhere;
        }

        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        $obj = $this->db->fetch_object($resql);
        $this->db->free($resql);

        if (!$obj) {
            return 0;
        }

        $this->hydrateFromRow($obj);

        return 1;
    }

    /**
     * Fetch a schema by UUID in current entity
     *
     * @param  string $uuid Schema UUID
     * @return int          >0 if found, 0 if not found, <0 on error
     */
    public function fetchByUuid(string $uuid): int
    {
        global $conf;

        $sql  = 'SELECT rowid, uuid, name, label, schema_kind, description, composed_of, json_schema, active, date_creation, tms, fk_user_creat, fk_user_modif, entity';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'schemas';
        $sql .= " WHERE uuid = '" . $this->db->escape($uuid) . "'";
        $sql .= ' AND entity = ' . ((int) $conf->entity);
        $sql .= ' ORDER BY rowid ASC LIMIT 1';

        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        $obj = $this->db->fetch_object($resql);
        $this->db->free($resql);

        if (!$obj) {
            return 0;
        }

        $this->hydrateFromRow($obj);

        return 1;
    }

    /**
     * Populate object properties from a DB row
     *
     * @param  stdClass $obj Database row
     * @return void
     */
    private function hydrateFromRow(stdClass $obj): void
    {
        $this->id            = (int) $obj->rowid;
        $this->ref           = (string) $obj->name;
        $this->uuid          = (string) $obj->uuid;
        $this->name          = (string) $obj->name;
        $this->label         = (string) $obj->label;
        $this->schema_kind   = $obj->schema_kind !== null ? (string) $obj->schema_kind : null;
        $this->description   = (string) ($obj->description ?? '');
        $this->composed_of   = $obj->composed_of !== null ? (string) $obj->composed_of : null;
        $this->json_schema   = (string) ($obj->json_schema ?? '');
        $this->active        = (int) $obj->active;
        $this->status        = (int) $obj->active;
        $this->date_creation = $this->db->jdate($obj->date_creation);
        $this->tms           = $this->db->jdate($obj->tms);
        $this->fk_user_creat = $obj->fk_user_creat !== null ? (int) $obj->fk_user_creat : null;
        $this->fk_user_modif = $obj->fk_user_modif !== null ? (int) $obj->fk_user_modif : null;
        $this->entity        = (int) $obj->entity;
    }

    /**
     * Fetch all schemas matching filter
     *
     * @param  string $sortorder Sort order
     * @param  string $sortfield Sort field
     * @param  int    $limit     Max rows
     * @param  int    $offset    SQL offset
     * @param  array<string, mixed> $filter Filter conditions ('active', 'schema_kind', 'search')
     * @return Schema[]|int               Array of Schema or <0 on error
     */
    public function fetchAll(string $sortorder = 'ASC', string $sortfield = 'label', int $limit = 0, int $offset = 0, array $filter = [])
    {
        $allowedSort = ['rowid', 'uuid', 'name', 'label', 'schema_kind', 'active', 'date_creation'];
        if (!in_array($sortfield, $allowedSort, true)) {
            $sortfield = 'label';
        }
        $sortorder = strtoupper($sortorder) === 'DESC' ? 'DESC' : 'ASC';

        $sql  = 'SELECT rowid, uuid, name, label, schema_kind, description, composed_of, json_schema, active, date_creation, tms, fk_user_creat, fk_user_modif, entity';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'schemas';
        $sql .= ' WHERE entity IN (' . getEntity('schemas') . ')';
        if (isset($filter['active'])) {
            $sql .= ' AND active = ' . ((int) $filter['active']);
        }
        if (!empty($filter['schema_kind'])) {
            $sql .= " AND schema_kind = '" . $this->db->escape((string) $filter['schema_kind']) . "'";
        }
        if (!empty($filter['search'])) {
            $term = $this->db->escape((string) $filter['search']);
            $sql .= " AND (label LIKE '%" . $term . "%' OR name LIKE '%" . $term . "%' OR uuid LIKE '%" . $term . "%' OR schema_kind LIKE '%" . $term . "%')";
        }
        $sql .= ' ORDER BY ' . $sortfield . ' ' . $sortorder;
        if ($limit > 0) {
            $sql .= $this->db->plimit($limit, $offset);
        }

        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        $list = [];
        while ($obj = $this->db->fetch_object($resql)) {
            $item = new self($this->db);
            $item->hydrateFromRow($obj);
            $list[$item->id] = $item;
        }
        $this->db->free($resql);

        return $list;
    }

    /**
     * Create a schema record in llx_schemas
     *
     * @param  User $user      User creating
     * @param  int  $notrigger Unused
     * @return int             Rowid if OK, <0 if KO
     */
    public function create(User $user, $notrigger = 0): int
    {
        global $conf;

        $now = dol_now();
        $entity = $this->entity > 0 ? (int) $this->entity : (int) $conf->entity;
        if ($this->name === '' && $this->label !== '') {
            $this->name = self::buildTechnicalName($this->label);
        }
        $this->ref = $this->name;

        $sql  = 'INSERT INTO ' . MAIN_DB_PREFIX . 'schemas (uuid, name, label, schema_kind, description, composed_of, json_schema, active, date_creation, fk_user_creat, entity)';
        $sql .= " VALUES ('" . $this->db->escape($this->uuid) . "',";
        $sql .= " '" . $this->db->escape($this->name) . "',";
        $sql .= " '" . $this->db->escape($this->label) . "',";
        $sql .= ($this->schema_kind !== null && $this->schema_kind !== '' ? " '" . $this->db->escape($this->schema_kind) . "'" : ' NULL') . ',';
        $sql .= " '" . $this->db->escape($this->description) . "',";
        $sql .= ($this->composed_of !== null && $this->composed_of !== '' ? " '" . $this->db->escape($this->composed_of) . "'" : ' NULL') . ',';
        $sql .= " '" . $this->db->escape($this->json_schema) . "',";
        $sql .= ' ' . ((int) $this->active) . ',';
        $sql .= " '" . $this->db->idate($now) . "',";
        $sql .= ' ' . ((int) $user->id) . ',';
        $sql .= ' ' . $entity . ')';

        if (!$this->db->query($sql)) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        $this->id            = (int) $this->db->last_insert_id(MAIN_DB_PREFIX . 'schemas');
        $this->date_creation = $now;
        $this->entity        = $entity;

        return $this->id;
    }

    /**
     * Update schema metadata in llx_schemas
     *
     * @param  User $user      User updating
     * @param  int  $notrigger Unused
     * @return int             >0 if OK, <0 if KO
     */
    public function update(User $user, $notrigger = 0): int
    {
        if (empty($this->id)) {
            return -1;
        }

        $sql  = 'UPDATE ' . MAIN_DB_PREFIX . 'schemas SET';
        $sql .= " label = '" . $this->db->escape($this->label) . "',";
        $sql .= ' schema_kind = ' . ($this->schema_kind !== null && $this->schema_kind !== '' ? "'" . $this->db->escape($this->schema_kind) . "'" : 'NULL') . ',';
        $sql .= " description = '" . $this->db->escape($this->description) . "',";
        $sql .= ' composed_of = ' . ($this->composed_of !== null && $this->composed_of !== '' ? "'" . $this->db->escape($this->composed_of) . "'" : 'NULL') . ',';
        if ($this->json_schema !== '') {
            $sql .= " json_schema = '" . $this->db->escape($this->json_schema) . "',";
        }
        $sql .= ' active = ' . ((int) $this->active) . ',';
        $sql .= ' fk_user_modif = ' . ((int) $user->id);
        $sql .= ' WHERE rowid = ' . ((int) $this->id);

        if (!$this->db->query($sql)) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        return 1;
    }

    /**
     * Delete schema when no Dolibarr objects are linked to it
     *
     * @param  User $user      User deleting
     * @param  int  $notrigger Unused
     * @return int             >0 if OK, -2 if linked objects exist, <0 on error
     */
    public function delete(User $user, $notrigger = 0): int
    {
        if (empty($this->id)) {
            return -1;
        }

        $links = $this->countLinkedObjects();
        if ($links < 0) {
            return -1;
        }
        if ($links > 0) {
            $this->error = 'SchemaHasLinkedObjects';
            return -2;
        }

        $this->db->begin();
        if (!$this->db->query('DELETE FROM ' . MAIN_DB_PREFIX . 'schemas_value WHERE fk_schema = ' . ((int) $this->id))
            || !$this->db->query('DELETE FROM ' . MAIN_DB_PREFIX . 'extrafields_schemas WHERE fk_schema = ' . ((int) $this->id))
            || !$this->db->query('DELETE FROM ' . MAIN_DB_PREFIX . 'schemas WHERE rowid = ' . ((int) $this->id))
        ) {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }
        $this->db->commit();

        return 1;
    }

    /**
     * Build a deterministic technical schema name (matches #38736 / schemasloader convention)
     *
     * @param  string $title Schema title
     * @return string
     */
    public static function buildTechnicalName(string $title): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($title)), '_');
        if ($slug === '') {
            $slug = 'schema';
        }

        return substr($slug, 0, 18) . '_' . substr(sha1($title), 0, 4);
    }

    /**
     * Count objects linked to this schema via llx_element_element
     *
     * @return int Count >= 0, or -1 on SQL error
     */
    public function countLinkedObjects(): int
    {
        $sql  = 'SELECT COUNT(*) AS nb FROM ' . MAIN_DB_PREFIX . 'element_element';
        $sql .= " WHERE (targettype = 'schemas' AND fk_target = " . ((int) $this->id) . ')';
        $sql .= " OR (sourcetype = 'schemas' AND fk_source = " . ((int) $this->id) . ')';

        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return -1;
        }
        $obj = $this->db->fetch_object($resql);
        $this->db->free($resql);

        return $obj ? (int) $obj->nb : 0;
    }

    /**
     * Fetch all field definitions of this schema from llx_extrafields_schemas
     *
     * @return stdClass[]
     */
    public function fetchFields(): array
    {
        if (empty($this->id)) {
            return [];
        }

        $sql  = 'SELECT rowid, name, entity, label, type, size, fieldcomputed, fielddefault, fieldunique, fieldrequired,';
        $sql .= ' perms, enabled, pos, alwayseditable, emptyonclone, param, list, printable, showintooltip, totalizable,';
        $sql .= ' langs, help, aiprompt, css, cssview, csslist, personal_data, fk_schema';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'extrafields_schemas';
        $sql .= ' WHERE fk_schema = ' . ((int) $this->id);
        $sql .= ' ORDER BY pos ASC, rowid ASC';

        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return [];
        }

        $fields = [];
        while ($obj = $this->db->fetch_object($resql)) {
            $fields[] = $obj;
        }
        $this->db->free($resql);

        return $fields;
    }

    /**
     * Replace all field definitions of this schema from JSON extrafields array
     *
     * @param  array<int, array<string, mixed>> $fields Decoded JSON extrafields
     * @param  User                             $user   Actor user
     * @return int                                      Number of fields written, or <0 on error
     */
    public function replaceFields(array $fields, User $user): int
    {
        global $conf;

        if (empty($this->id)) {
            return -1;
        }

        $entity = $this->entity > 0 ? (int) $this->entity : (int) $conf->entity;

        $this->db->begin();
        if (!$this->db->query('DELETE FROM ' . MAIN_DB_PREFIX . 'extrafields_schemas WHERE fk_schema = ' . ((int) $this->id))) {
            $this->error = $this->db->lasterror();
            $this->db->rollback();
            return -1;
        }

        $count = 0;
        $now   = dol_now();
        foreach ($fields as $field) {
            if (!is_array($field) || empty($field['name'])) {
                continue;
            }
            $name = (string) $field['name'];
            if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/i', $name)) {
                continue;
            }

            $paramRaw = $field['param'] ?? '';
            if (is_array($paramRaw)) {
                $paramStr = empty($paramRaw) ? '' : json_encode($paramRaw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $paramStr = (string) $paramRaw;
            }

            $size = isset($field['size']) && (string) $field['size'] !== '' ? "'" . $this->db->escape(substr((string) $field['size'], 0, 8)) . "'" : 'NULL';
            $listVal = isset($field['list']) ? (string) $field['list'] : (isset($field['visible']) ? (string) $field['visible'] : '1');

            $sql  = 'INSERT INTO ' . MAIN_DB_PREFIX . 'extrafields_schemas';
            $sql .= ' (name, entity, label, type, size, fieldcomputed, fielddefault, fieldunique, fieldrequired, perms, enabled, pos, alwayseditable, emptyonclone, param, list, printable, showintooltip, totalizable, langs, help, aiprompt, css, cssview, csslist, personal_data, fk_user_author, fk_schema, datec)';
            $sql .= " VALUES ('" . $this->db->escape($name) . "',";
            $sql .= ' ' . $entity . ',';
            $sql .= " '" . $this->db->escape((string) ($field['label'] ?? $name)) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['type'] ?? 'varchar')) . "',";
            $sql .= ' ' . $size . ',';
            $sql .= " '" . $this->db->escape((string) ($field['computed'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['default'] ?? '')) . "',";
            $sql .= ' ' . ((int) ($field['unique'] ?? 0)) . ',';
            $sql .= ' ' . ((int) ($field['required'] ?? 0)) . ',';
            $sql .= " '" . $this->db->escape((string) ($field['perms'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['enabled'] ?? '1')) . "',";
            $sql .= ' ' . ((int) ($field['pos'] ?? (($count + 1) * 10))) . ',';
            $sql .= ' ' . ((int) ($field['alwayseditable'] ?? 0)) . ',';
            $sql .= ' ' . ((int) ($field['emptyonclone'] ?? 0)) . ',';
            $sql .= " '" . $this->db->escape((string) $paramStr) . "',";
            $sql .= " '" . $this->db->escape($listVal) . "',";
            $sql .= ' ' . ((int) ($field['printable'] ?? 0)) . ',';
            $sql .= ' ' . ((int) ($field['showintooltip'] ?? 0)) . ',';
            $sql .= ' ' . ((int) ($field['totalizable'] ?? 0)) . ',';
            $sql .= " '" . $this->db->escape((string) ($field['langs'] ?? ($field['langfile'] ?? ''))) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['help'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['aiprompt'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['css'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['cssview'] ?? '')) . "',";
            $sql .= " '" . $this->db->escape((string) ($field['csslist'] ?? '')) . "',";
            $sql .= ' ' . ((int) ($field['personal_data'] ?? 0)) . ',';
            $sql .= ' ' . ((int) $user->id) . ',';
            $sql .= ' ' . ((int) $this->id) . ',';
            $sql .= " '" . $this->db->idate($now) . "')";

            if (!$this->db->query($sql)) {
                $this->error = $this->db->lasterror();
                $this->db->rollback();
                return -1;
            }
            $count++;
        }

        $this->db->commit();

        return $count;
    }

    /**
     * Build a Dolibarr ExtraFields instance hydrated from llx_extrafields_schemas
     * so native Dolibarr field rendering/parsing applies seamlessly.
     *
     * @param  string $objectKey Key under $extrafields->attributes (defaults to 'schemas_' . $this->id)
     * @return ExtraFields
     */
    public function buildExtraFieldsObject(string $objectKey = ''): ExtraFields
    {
        if ($objectKey === '') {
            $objectKey = $this->getExtraFieldsObjectKey();
        }

        $ef = new ExtraFields($this->db);
        $ef->attributes[$objectKey] = [
            'type'           => [],
            'label'          => [],
            'size'           => [],
            'computed'       => [],
            'default'        => [],
            'unique'         => [],
            'required'       => [],
            'perms'          => [],
            'enabled'        => [],
            'pos'            => [],
            'alwayseditable' => [],
            'emptyonclone'   => [],
            'param'          => [],
            'list'           => [],
            'printable'      => [],
            'showintooltip'  => [],
            'totalizable'    => [],
            'langfile'       => [],
            'help'           => [],
            'aiprompt'       => [],
            'css'            => [],
            'cssview'        => [],
            'csslist'        => [],
            'personal_data'  => [],
        ];

        foreach ($this->fetchFields() as $f) {
            $key = (string) $f->name;
            $ef->attributes[$objectKey]['type'][$key]           = (string) ($f->type ?: 'varchar');
            $ef->attributes[$objectKey]['label'][$key]          = (string) $f->label;
            $ef->attributes[$objectKey]['size'][$key]           = (string) ($f->size ?? '');
            $ef->attributes[$objectKey]['computed'][$key]       = (string) ($f->fieldcomputed ?? '');
            $ef->attributes[$objectKey]['default'][$key]        = (string) ($f->fielddefault ?? '');
            $ef->attributes[$objectKey]['unique'][$key]         = (int) ($f->fieldunique ?? 0);
            $ef->attributes[$objectKey]['required'][$key]       = (int) ($f->fieldrequired ?? 0);
            $ef->attributes[$objectKey]['perms'][$key]          = ($f->perms !== null && $f->perms !== '') ? (string) $f->perms : '1';
            $ef->attributes[$objectKey]['enabled'][$key]        = ($f->enabled !== null && $f->enabled !== '') ? (string) $f->enabled : '1';
            $ef->attributes[$objectKey]['pos'][$key]            = (int) ($f->pos ?? 0);
            $ef->attributes[$objectKey]['alwayseditable'][$key] = (int) ($f->alwayseditable ?? 0);
            $ef->attributes[$objectKey]['emptyonclone'][$key]   = (int) ($f->emptyonclone ?? 0);
            $ef->attributes[$objectKey]['param'][$key]          = self::decodeParam((string) ($f->param ?? ''));
            $ef->attributes[$objectKey]['list'][$key]           = ($f->list !== null && $f->list !== '') ? (string) $f->list : '1';
            $ef->attributes[$objectKey]['printable'][$key]      = (int) ($f->printable ?? 0);
            $ef->attributes[$objectKey]['showintooltip'][$key]  = (int) ($f->showintooltip ?? 0);
            $ef->attributes[$objectKey]['totalizable'][$key]    = (int) ($f->totalizable ?? 0);
            $ef->attributes[$objectKey]['langfile'][$key]       = (string) ($f->langs ?? '');
            $ef->attributes[$objectKey]['help'][$key]           = (string) ($f->help ?? '');
            $ef->attributes[$objectKey]['aiprompt'][$key]       = (string) ($f->aiprompt ?? '');
            $ef->attributes[$objectKey]['css'][$key]            = (string) ($f->css ?? '');
            $ef->attributes[$objectKey]['cssview'][$key]        = (string) ($f->cssview ?? '');
            $ef->attributes[$objectKey]['csslist'][$key]        = (string) ($f->csslist ?? '');
            $ef->attributes[$objectKey]['personal_data'][$key]  = (int) ($f->personal_data ?? 0);
        }

        return $ef;
    }

    /**
     * Key used inside ExtraFields::$attributes for this schema
     *
     * @return string
     */
    public function getExtraFieldsObjectKey(): string
    {
        return 'schemas_' . ((int) $this->id);
    }

    /**
     * Decode stored param metadata into Dolibarr ExtraFields ['options' => [...]] shape
     *
     * @param  string $raw Raw JSON or serialized string
     * @return array<string, mixed>
     */
    public static function decodeParam(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['options' => []];
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            $unserialized = @unserialize($trimmed, ['allowed_classes' => false]);
            if (is_array($unserialized)) {
                $decoded = $unserialized;
            }
        }
        if (!is_array($decoded)) {
            return ['options' => []];
        }

        if (isset($decoded['options']) && is_array($decoded['options'])) {
            return $decoded;
        }

        return ['options' => $decoded];
    }

    /**
     * Link this schema to a Dolibarr object in llx_element_element
     *
     * @param  string $elementType Object element type (e.g. 'product')
     * @param  int    $objectId    Object rowid
     * @return int                 1 if linked or already linked, <0 on error
     */
    public function linkToObject(string $elementType, int $objectId): int
    {
        if (empty($this->id) || $elementType === '' || $objectId <= 0) {
            return -1;
        }

        $sqlCheck  = 'SELECT rowid FROM ' . MAIN_DB_PREFIX . 'element_element';
        $sqlCheck .= " WHERE sourcetype = '" . $this->db->escape($elementType) . "'";
        $sqlCheck .= ' AND fk_source = ' . ((int) $objectId);
        $sqlCheck .= " AND targettype = 'schemas'";
        $sqlCheck .= ' AND fk_target = ' . ((int) $this->id);
        $resCheck = $this->db->query($sqlCheck);
        if (!$resCheck) {
            $this->error = $this->db->lasterror();
            return -1;
        }
        if ($this->db->num_rows($resCheck) > 0) {
            $this->db->free($resCheck);
            return 1;
        }
        $this->db->free($resCheck);

        $sql  = 'INSERT INTO ' . MAIN_DB_PREFIX . 'element_element (fk_source, sourcetype, fk_target, targettype)';
        $sql .= ' VALUES (' . ((int) $objectId) . ", '" . $this->db->escape($elementType) . "', " . ((int) $this->id) . ", 'schemas')";
        if (!$this->db->query($sql)) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        return 1;
    }

    /**
     * Unlink this schema from a Dolibarr object in llx_element_element
     *
     * @param  string $elementType Object element type
     * @param  int    $objectId    Object rowid
     * @return int                 >0 if OK, <0 on error
     */
    public function unlinkFromObject(string $elementType, int $objectId): int
    {
        if (empty($this->id) || $elementType === '' || $objectId <= 0) {
            return -1;
        }

        $sql  = 'DELETE FROM ' . MAIN_DB_PREFIX . 'element_element';
        $sql .= " WHERE ((sourcetype = '" . $this->db->escape($elementType) . "' AND fk_source = " . ((int) $objectId) . " AND targettype = 'schemas' AND fk_target = " . ((int) $this->id) . ')';
        $sql .= " OR (targettype = '" . $this->db->escape($elementType) . "' AND fk_target = " . ((int) $objectId) . " AND sourcetype = 'schemas' AND fk_source = " . ((int) $this->id) . '))';

        if (!$this->db->query($sql)) {
            $this->error = $this->db->lasterror();
            return -1;
        }

        return 1;
    }

    /**
     * Fetch all schemas linked to a Dolibarr object
     *
     * @param  DoliDB $db          Database handler
     * @param  string $elementType Object element type (e.g. 'product')
     * @param  int    $objectId    Object rowid
     * @param  bool   $activeOnly  Only active schemas
     * @return Schema[]
     */
    public static function fetchForObject(DoliDB $db, string $elementType, int $objectId, bool $activeOnly = true): array
    {
        if ($elementType === '' || $objectId <= 0) {
            return [];
        }

        $elem = $db->escape($elementType);
        $sql  = 'SELECT DISTINCT s.rowid, s.uuid, s.name, s.label, s.schema_kind, s.description, s.composed_of, s.json_schema, s.active, s.date_creation, s.tms, s.fk_user_creat, s.fk_user_modif, s.entity';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'schemas s';
        $sql .= ' INNER JOIN ' . MAIN_DB_PREFIX . 'element_element ee ON (';
        $sql .= " (ee.sourcetype = '" . $elem . "' AND ee.fk_source = " . ((int) $objectId) . " AND ee.targettype = 'schemas' AND ee.fk_target = s.rowid)";
        $sql .= " OR (ee.targettype = '" . $elem . "' AND ee.fk_target = " . ((int) $objectId) . " AND ee.sourcetype = 'schemas' AND ee.fk_source = s.rowid)";
        $sql .= ')';
        $sql .= ' WHERE s.entity IN (' . getEntity('schemas') . ')';
        if ($activeOnly) {
            $sql .= ' AND s.active = 1';
        }
        $sql .= ' ORDER BY s.label ASC, s.rowid ASC';

        $resql = $db->query($sql);
        if (!$resql) {
            return [];
        }

        $out = [];
        while ($obj = $db->fetch_object($resql)) {
            $schema = new self($db);
            $schema->hydrateFromRow($obj);
            $out[$schema->id] = $schema;
        }
        $db->free($resql);

        return $out;
    }
}
