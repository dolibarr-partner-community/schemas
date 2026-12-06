-- Copyright (C) 2026 Dolibarr Partner Community
--
-- Table with all fields description to request it like Dolibarr native extrafields (#38736).

CREATE TABLE IF NOT EXISTS llx_extrafields_schemas (
    rowid          integer AUTO_INCREMENT PRIMARY KEY,
    name           varchar(64) NOT NULL,
    entity         integer DEFAULT 1 NOT NULL,
    label          varchar(255) NOT NULL,
    type           varchar(64),
    size           varchar(8) DEFAULT NULL,
    fieldcomputed  text,
    fielddefault   text,
    fieldunique    integer DEFAULT 0,
    fieldrequired  integer DEFAULT 0,
    perms          varchar(255),
    enabled        varchar(255),
    pos            integer DEFAULT 0,
    alwayseditable integer DEFAULT 0,
    emptyonclone   integer DEFAULT 0,
    param          text,
    list           varchar(255) DEFAULT '1',
    printable      integer DEFAULT 0,
    showintooltip  integer DEFAULT 0,
    totalizable    boolean DEFAULT false,
    langs          varchar(64),
    help           text,
    aiprompt       text,
    css            varchar(255),
    cssview        varchar(255),
    csslist        varchar(255),
    personal_data  integer DEFAULT 0,
    fk_user_author integer,
    fk_user_modif  integer,
    fk_schema      integer NOT NULL,
    datec          datetime,
    tms            timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
