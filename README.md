# Schemas (Dolibarr Typologies)

Core-ready Dolibarr module implementing **object typologies / schemas** on top of the Dolibarr 25 data model ([Dolibarr#38736](https://github.com/Dolibarr/dolibarr/pull/38736)):

- **`llx_schemas`** & **`llx_extrafields_schemas`**: standard schema metadata and field definitions (created automatically if missing on Dolibarr 20–24, reused natively on Dolibarr 25+).
- **`llx_element_element`**: links any Dolibarr object (`service`, `product`, `contrat`, `propal`, `societe`, etc.) to one or more schemas.
- **`llx_schemas_value`**: normalized row-based value storage so objects can hold 300+ schema fields across unlimited schemas without hitting MySQL column or row-size limits.
- **Native Dolibarr rendering**: hydrates `ExtraFields` in memory so native field types (`varchar`, `html`, `int`, `sellist`, `select`, `date`, `datetime`, `boolean`, `separate`, etc.) render and edit natively on cards.
- **JSON Schema import**: import `.json` files or fetch by UUID from [schemas.cap-rel.fr](https://schemas.cap-rel.fr/).
- **First bundled Service typology**: `schemas/service_formation_qualiopi.json` (*Service de formation (Qualiopi)*) supporting DoliMeet's Qualiopi Training Programme (`Evarisk/dolimeet#1071`).

## License

GPL-3.0-or-later (`LICENSE`).
