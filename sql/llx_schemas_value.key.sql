-- Copyright (C) 2026 Dolibarr Partner Community

ALTER TABLE llx_schemas_value ADD UNIQUE INDEX uk_schemas_value_obj_field (entity, fk_schema, element_type, fk_object, field_name);
ALTER TABLE llx_schemas_value ADD INDEX idx_schemas_value_object (element_type, fk_object);
ALTER TABLE llx_schemas_value ADD CONSTRAINT fk_schemas_value_fk_schema FOREIGN KEY (fk_schema) REFERENCES llx_schemas (rowid);
