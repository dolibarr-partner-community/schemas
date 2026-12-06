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
 * \defgroup   schemas     Module Schemas
 * \brief      Object schemas / typologies descriptor based on llx_schemas and llx_extrafields_schemas
 * \file       core/modules/modSchemas.class.php
 * \ingroup    schemas
 */

include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module Schemas
 */
class modSchemas extends DolibarrModules
{
    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $conf, $langs;

        $this->db = $db;

        $this->numero       = 436354;
        $this->rights_class = 'schemas';
        $this->family       = 'technic';
        $this->module_position = '90';
        $this->name         = preg_replace('/^mod/i', '', get_class($this));
        $this->description  = 'SchemasDescription';
        $this->descriptionlong = 'SchemasDescriptionLong';
        $this->editor_name  = 'Dolibarr Partner Community';
        $this->editor_url   = 'https://github.com/dolibarr-partner-community/schemas';
        $this->version      = '1.0.0';
        $this->const_name   = 'MAIN_MODULE_' . strtoupper($this->name);
        $this->picto        = 'generic';

        $this->module_parts = [
            'triggers' => 1,
            'hooks'    => ['all'],
        ];

        $this->dirs = ['/schemas/temp'];

        $this->config_page_url = ['setup.php@schemas'];
        $this->hidden          = false;
        $this->depends         = [];
        $this->requiredby      = [];
        $this->conflictwith    = [];
        $this->langfiles       = ['schemas@schemas'];
        $this->phpmin          = [7, 4];
        $this->need_dolibarr_version = [20, 0];

        $this->const = [
            0 => ['SCHEMAS_ENABLED_ELEMENTS', 'chaine', 'product,service', 'Dolibarr object elements enabled for schemas', 0, 'current', 0],
            1 => ['SCHEMAS_CATALOG_URL', 'chaine', 'https://schemas.cap-rel.fr/catalog.php', 'Remote JSON schema catalog URL', 0, 'current', 0],
            2 => ['SCHEMAS_DOWNLOAD_URL', 'chaine', 'https://schemas.cap-rel.fr/download.php?uuid=%s', 'Remote JSON schema download URL pattern', 0, 'current', 0],
        ];

        if (!isset($conf->schemas) || !isset($conf->schemas->enabled)) {
            $conf->schemas = new stdClass();
            $conf->schemas->enabled = 0;
        }

        // Permissions
        $this->rights = [];
        $r = 0;

        $this->rights[$r][0] = $this->numero + 1;
        $this->rights[$r][1] = 'ReadSchemas';
        $this->rights[$r][4] = 'read';
        $r++;

        $this->rights[$r][0] = $this->numero + 2;
        $this->rights[$r][1] = 'CreateUpdateSchemas';
        $this->rights[$r][4] = 'write';
        $r++;

        $this->rights[$r][0] = $this->numero + 3;
        $this->rights[$r][1] = 'DeleteSchemas';
        $this->rights[$r][4] = 'delete';
        $r++;

        // Menus
        $this->menu = [];
        $m = 0;

        $this->menu[$m++] = [
            'fk_menu'  => 'fk_mainmenu=tools',
            'type'     => 'left',
            'titre'    => 'SchemasMenu',
            'prefix'   => img_picto('', $this->picto, 'class="paddingright pictofixedwidth valignmiddle"'),
            'mainmenu' => 'tools',
            'leftmenu' => 'schemas',
            'url'      => '/schemas/schema_list.php',
            'langs'    => 'schemas@schemas',
            'position' => 1100,
            'enabled'  => 'isModEnabled("schemas")',
            'perms'    => '$user->hasRight("schemas", "read")',
            'target'   => '',
            'user'     => 2,
        ];
    }

    /**
     * Function called when module is enabled.
     *
     * @param  string $options Options when enabling module
     * @return int             1 if OK, 0 if KO
     */
    public function init($options = '')
    {
        global $user;

        $result = $this->_load_tables('/schemas/sql/');
        if ($result < 0) {
            return -1;
        }

        $sql    = [];
        $initRes = $this->_init($sql, $options);
        if ($initRes <= 0) {
            return $initRes;
        }

        // Seed bundled schemas (including the first "Service de formation (Qualiopi)" typology) idempotently
        require_once __DIR__ . '/../../class/schemacatalog.class.php';
        $catalog = new SchemaCatalog($this->db);
        if (is_object($user) && $user->id > 0) {
            $catalog->importFromDirectory(__DIR__ . '/../../schemas', $user, false);
        }

        return $initRes;
    }

    /**
     * Function called when module is disabled.
     *
     * @param  string $options Options when disabling module
     * @return int             1 if OK, 0 if KO
     */
    public function remove($options = '')
    {
        $sql = [];
        return $this->_remove($sql, $options);
    }
}
