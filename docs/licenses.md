# Licensing and Third-Party Attributions

## Project License Status

- **Axiom project license:** Pending final selection by the repository owner (`DanzzuPMP`). No project-wide `LICENSE` file has been added yet.
- **Inherited codebase notices:** Existing PocketMine-MP, PW10, and MiSoft source files in `src/` and `vendor/` retain their original upstream copyright headers (which reference GNU LGPL-3.0 in inherited headers). Any future license decision must account for these inherited files or replace affected modules cleanly where required.

## External Reference Audit Policy

Before any external code, data schema, or protocol mapping is referenced or integrated during Java Edition (`1.21.4` / protocol `769`) development, its upstream license must be verified directly from its repository and recorded below for owner review:

| Repository / Source | Role | License Status | Notes |
|---|---|---|---|
| `Azvyl/BigBrother-NG` | Architecture study (PHP PocketMine Java translation, async chunking) | LGPL-3.0 (noted in project plan; verify repository `LICENSE` before use) | Legacy Java `1.12.2` / experimental `1.16.4`; study patterns only, do not copy code verbatim |
| `lovetwice1012/BigBrother-1` | BigBrother fork comparison | Pending inspection | Check branch history, last commit date, target Java version, and license file before consulting |
| `GeyserMC/Geyser` | Cross-edition block, item, entity, and inventory mapping concepts | Pending inspection | Check repository license before using any data or mapping definitions |
| `PrismarineJS/minecraft-data` | Target Java `1.21.4` (protocol `769`) packet schemas and registries | Pending inspection | Verify upstream license before extracting or generating data tables |
| `minecraft.wiki` | Java Edition protocol specification (`Handshake`, `Status`, `Login`, `Configuration`, `Play`) | Reference documentation | Cross-check wire formats against `minecraft-data` |
