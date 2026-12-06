-- Copyright (C) 2026 Dolibarr Partner Community
--
-- Normalized row-based values for objects linked to schemas (avoids MySQL row-size/column limits).

CREATE TABLE IF NOT EXISTS llx_schemas_value (
    rowid         integer AUTO_INCREMENT PRIMARY KEY,
    entity        integer DEFAULT 1 NOT NULL,
    fk_schema     integer NOT NULL,
    element_type  varchar(64) NOT NULL,
    fk_object     integer NOT NULL,
    field_name    varchar(64) NOT NULL,
    value_text    mediumtext NULL,
    date_creation datetime NOT NULL,
    tms           timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer,
    fk_user_modif integer
) ENGINE=innodb;
