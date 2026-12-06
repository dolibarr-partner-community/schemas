-- Copyright (C) 2026 Dolibarr Partner Community
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.

CREATE TABLE IF NOT EXISTS llx_schemas (
    rowid         integer AUTO_INCREMENT PRIMARY KEY,
    uuid          varchar(64) NOT NULL,
    name          varchar(64) NOT NULL,
    label         varchar(255) NOT NULL,
    schema_kind   varchar(32) NULL,
    description   text,
    composed_of   text NULL,
    json_schema   mediumtext,
    active        integer DEFAULT 1 NOT NULL,
    date_creation datetime NOT NULL,
    tms           timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fk_user_creat integer,
    fk_user_modif integer,
    entity        integer DEFAULT 1 NOT NULL
) ENGINE=innodb;
