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
 * \file    class/schemacatalog.class.php
 * \ingroup schemas
 * \brief   Import JSON schemas into llx_schemas / llx_extrafields_schemas (local files and remote catalog)
 */

require_once DOL_DOCUMENT_ROOT . '/core/lib/geturl.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once __DIR__ . '/schema.class.php';

/**
 * Catalog client and JSON schema importer compatible with schemas.cap-rel.fr and #38736
 */
class SchemaCatalog
{
    const DEFAULT_CATALOG_URL  = 'https://schemas.cap-rel.fr/catalog.php';
    const DEFAULT_DOWNLOAD_URL = 'https://schemas.cap-rel.fr/download.php?uuid=%s';
    const DEFAULT_CACHE_TTL    = 86400;

    /** @var DoliDB */
    public $db;

    /** @var string */
    public $error = '';

    /** @var bool */
    public $alreadyPresent = false;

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
     * Import a decoded JSON schema into llx_schemas and llx_extrafields_schemas
     *
     * @param  array<string, mixed> $json           Decoded JSON schema
     * @param  User                 $user           Actor user
     * @param  bool                 $updateExisting Refresh metadata & fields if schema UUID already exists
     * @return int                                  Rowid in llx_schemas (>0), or <0 on error
     */
    public function importFromJson(array $json, User $user, bool $updateExisting = false): int
    {
        global $conf;

        $this->alreadyPresent = false;
        if (!$this->validateSchemaJson($json)) {
            return -1;
        }

        $uuid   = (string) $json['uuid'];
        $title  = (string) $json['title'];
        $kind   = !empty($json['schema_kind']) ? (string) $json['schema_kind'] : (!empty($json['elementtype']) ? (string) $json['elementtype'] : null);
        $desc   = isset($json['description']) ? (string) $json['description'] : '';
        $comp   = !empty($json['composed_of']) ? json_encode($json['composed_of'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $rawStr = (string) json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $schema = new Schema($this->db);
        $found  = $schema->fetchByUuid($uuid);
        if ($found < 0) {
            $this->error = $schema->error;
            return -1;
        }

        if ($found > 0) {
            $this->alreadyPresent = true;
            if (!$updateExisting) {
                return (int) $schema->id;
            }
            $schema->label       = $title;
            $schema->schema_kind = $kind;
            $schema->description = $desc;
            $schema->composed_of = is_string($comp) ? $comp : null;
            $schema->json_schema = $rawStr;
            if ($schema->update($user) < 0) {
                $this->error = $schema->error;
                return -1;
            }
            if ($schema->replaceFields($json['extrafields'], $user) < 0) {
                $this->error = $schema->error;
                return -1;
            }

            return (int) $schema->id;
        }

        $schema->uuid        = $uuid;
        $schema->name        = Schema::buildTechnicalName($title);
        $schema->label       = $title;
        $schema->schema_kind = $kind;
        $schema->description = $desc;
        $schema->composed_of = is_string($comp) ? $comp : null;
        $schema->json_schema = $rawStr;
        $schema->active      = 1;
        $schema->entity      = (int) $conf->entity;

        $schemaId = $schema->create($user);
        if ($schemaId <= 0) {
            $this->error = $schema->error;
            return -1;
        }

        if ($schema->replaceFields($json['extrafields'], $user) < 0) {
            $this->error = $schema->error;
            return -1;
        }

        return $schemaId;
    }

    /**
     * Import all .json schema files shipped inside a directory (idempotent)
     *
     * @param  string $directory      Directory path
     * @param  User   $user           Actor user
     * @param  bool   $updateExisting Update fields if UUID already exists
     * @return int                    Count of imported/updated schemas, <0 on error
     */
    public function importFromDirectory(string $directory, User $user, bool $updateExisting = false): int
    {
        if (!is_dir($directory)) {
            return 0;
        }

        $files = glob(rtrim($directory, '/\\') . '/*.json');
        if (!is_array($files)) {
            return 0;
        }

        $count = 0;
        foreach ($files as $file) {
            $raw  = (string) file_get_contents($file);
            $json = json_decode($raw, true);
            if (!is_array($json)) {
                continue;
            }
            $res = $this->importFromJson($json, $user, $updateExisting);
            if ($res < 0) {
                return -1;
            }
            $count++;
        }

        return $count;
    }

    /**
     * Validate mandatory fields of a schema JSON payload
     *
     * @param  array<string, mixed> $json Decoded JSON
     * @return bool
     */
    public function validateSchemaJson(array $json): bool
    {
        if (empty($json['uuid']) || !is_string($json['uuid']) || strlen($json['uuid']) > 64) {
            $this->error = 'SchemasErrorMissingUuid';
            return false;
        }
        if (empty($json['title']) || !is_string($json['title'])) {
            $this->error = 'SchemasErrorMissingTitle';
            return false;
        }
        if (!isset($json['extrafields']) || !is_array($json['extrafields'])) {
            $this->error = 'SchemasErrorMissingFields';
            return false;
        }

        foreach ($json['extrafields'] as $field) {
            if (!is_array($field) || empty($field['name'])) {
                continue;
            }
            if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/i', (string) $field['name'])) {
                $this->error = 'SchemasErrorInvalidFieldName';
                return false;
            }
        }

        return true;
    }

    /**
     * Path of the local catalog cache file
     *
     * @return string
     */
    public function getCacheFilePath(): string
    {
        global $conf;

        $dir = !empty($conf->schemas->dir_output) ? $conf->schemas->dir_output : (DOL_DATA_ROOT . '/schemas');
        if (!is_dir($dir)) {
            dol_mkdir($dir);
        }

        return $dir . '/catalog-cache.json';
    }

    /**
     * Fetch catalog items from local cache or remote schemas.cap-rel.fr endpoint
     *
     * @param  bool $forceRefresh Bypass local cache TTL
     * @return array<int, array<string, mixed>>
     */
    public function fetchRemoteCatalog(bool $forceRefresh = false): array
    {
        $cacheFile = $this->getCacheFilePath();
        $ttl       = getDolGlobalInt('SCHEMAS_CATALOG_CACHE_TTL', self::DEFAULT_CACHE_TTL);

        if (!$forceRefresh && is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['items']) && (time() - (int) ($cached['fetched_at'] ?? 0)) < $ttl) {
                return $cached['items'];
            }
        }

        $catalogUrl = getDolGlobalString('SCHEMAS_CATALOG_URL', self::DEFAULT_CATALOG_URL);
        $localAllowed = getDolGlobalInt('SCHEMAS_ALLOW_LOCAL_URL', 0);
        $res = getURLContent($catalogUrl, 'GET', '', 1, [], ['http', 'https'], $localAllowed ? 2 : 0, 1);

        if (!empty($res['curl_error_no']) || (int) ($res['http_code'] ?? 0) !== 200 || empty($res['content'])) {
            $this->error = 'SchemasRemoteFetchFailed';
            if (is_file($cacheFile)) {
                $fallback = json_decode((string) file_get_contents($cacheFile), true);
                if (is_array($fallback) && !empty($fallback['items'])) {
                    return $fallback['items'];
                }
            }
            return [];
        }

        $decoded = json_decode((string) $res['content'], true);
        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            $this->error = 'SchemasRemoteInvalidJson';
            return [];
        }

        file_put_contents($cacheFile, json_encode(['fetched_at' => time(), 'items' => $decoded['items']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $decoded['items'];
    }

    /**
     * Download and import a single schema from the remote catalog by UUID
     *
     * @param  string $uuid Schema UUID
     * @param  User   $user Actor user
     * @param  string $lang Optional language code (e.g. 'fr', 'en')
     * @return int          Schema rowid (>0) or <0 on error
     */
    public function importRemoteByUuid(string $uuid, User $user, string $lang = ''): int
    {
        if (!preg_match('/^[a-f0-9_-]{8,64}$/i', $uuid)) {
            $this->error = 'SchemasErrorMissingUuid';
            return -1;
        }

        $pattern = getDolGlobalString('SCHEMAS_DOWNLOAD_URL', self::DEFAULT_DOWNLOAD_URL);
        $url     = sprintf($pattern, urlencode($uuid));
        if ($lang !== '' && preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $lang)) {
            $url .= (strpos($url, '?') !== false ? '&' : '?') . 'lang=' . urlencode($lang);
        }

        $localAllowed = getDolGlobalInt('SCHEMAS_ALLOW_LOCAL_URL', 0);
        $res = getURLContent($url, 'GET', '', 1, [], ['http', 'https'], $localAllowed ? 2 : 0, 1);
        if (!empty($res['curl_error_no']) || (int) ($res['http_code'] ?? 0) !== 200 || empty($res['content'])) {
            $this->error = 'SchemasRemoteFetchFailed';
            return -1;
        }

        $decoded = json_decode((string) $res['content'], true);
        if (!is_array($decoded)) {
            $this->error = 'SchemasRemoteInvalidJson';
            return -1;
        }

        return $this->importFromJson($decoded, $user);
    }
}
