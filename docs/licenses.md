# Licensing and Third-Party Attributions

## Project License Status

- Axiom project license: Pending final selection by the repository owner (`DanzzuPMP`). No project-wide `LICENSE` file has been added yet.
- Inherited codebase notices: Existing PocketMine-MP source files in `src/pocketmine/` retain an unobtrusive footer notice (`Based on PocketMine-MP (LGPL-3.0)`). All original `src/Axiom/` modules avoid LGPL-3.0 dependency contamination so the owner retains licensing flexibility for new code.

## External Reference Audit

Upstream repositories inspected for Java Edition architecture, protocol specifications, and mapping schemas:

| Repository / Source | Role | Upstream License | Usage Policy |
|---|---|---|---|
| `Azvyl/BigBrother-NG` | Architecture study (PHP PocketMine Java interface, async chunk serialization) | LGPL-3.0 (`1.16.4` branch, last push `2022-11-26`) | Study architecture patterns only; do not copy code into `src/Axiom/` due to LGPL-3.0 conflict with owner licensing preference |
| `lovetwice1012/BigBrother-1` | BigBrother fork comparison (`master`, `base`, `1.16.4` branches) | LGPL-3.0 (`1.16.4` branch, last push `2022-05-22`) | Reference comparison only; legacy `1.12.2`/`1.16.4` target; do not copy code |
| `GeyserMC/Geyser` | Cross-edition block, item, entity, and inventory mapping concepts | MIT (`master` branch, active `2026-11-25`) | Permissive MIT; attribute Geyser if any data mapping logic or tables are adapted |
| `PrismarineJS/minecraft-data` | Authoritative packet layouts, registries, block states, items, entities for Java `1.21.4` (`769`) | MIT (`README.md`) | Permissive MIT; safe source for generating `1.21.4` static PHP/JSON registry tables |
| `minecraft.wiki` | Protocol state machine (`Handshake`, `Status`, `Login`, `Configuration`, `Play`) | Documentation reference | Cross-check wire field encodings against `minecraft-data` `1.21.4` schemas |
