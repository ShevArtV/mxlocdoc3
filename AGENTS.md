# Правила для агентов

Репозиторий публичный: в коммитах, changelog и спеках — что изменено, без подробностей уязвимостей.

## Две линии

MODX 2 — `mxlocdoc` (1.x), MODX 3 — `mxlocdoc3` (2.x). Поведение, лексикон, JS, CSS и справка одинаковы:
правка вносится в обе линии.

## Спецификации: OpenSpec

Требования — в `openspec/specs/<capability>/spec.md`. Смена поведения — change в `openspec/changes/<id>/`
(`proposal.md`, `tasks.md`, дельты спек), перед мержем `openspec archive <id> --yes`. Исправление, которое
возвращает описанное поведение, change не требует. Проверка — `openspec validate --all --strict --no-interactive`.

## Справка пакета

- Правится в `docs/`, копия — в `core/components/mxlocdoc/manual/` (должны совпадать).
- При обновлении установщик отличает нетронутую справку от документов проекта по списку sha256 в
  `core/components/mxlocdoc/install/shipped.php`. Меняешь справку — после коммита перегенерируй список:
  `python3 tools/shipped.py`.
- В `core/components/mxlocdoc/docs/` лежат только `changelog.txt`, `readme.txt`, `license.txt`.
