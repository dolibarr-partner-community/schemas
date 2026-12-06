-- Copyright (C) 2026 Dolibarr Partner Community

ALTER TABLE llx_schemas ADD UNIQUE INDEX uk_schemas_name (name, entity);
ALTER TABLE llx_schemas ADD INDEX idx_schemas_uuid (uuid);
ALTER TABLE llx_schemas ADD INDEX idx_schemas_kind (schema_kind, entity);
