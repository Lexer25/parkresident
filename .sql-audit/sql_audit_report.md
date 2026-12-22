# Сверка SQL-скриптов setup с реальной БД

- **Дата:** 2026-12-15
- **БД:** `127.0.0.1:D:\rrr\hl\ShieldPro_rest.GDB` (DSN `HL`, Firebird 1.5, кодировка БД WIN1251)
- **Проверено:** 23 файла `*.sql` в `modules/setup/config/sql` (20 в корне + 3 в `data/`)
- **Способ:** `isql -x` (фактический DDL) + системные таблицы Firebird (`RDB$RELATION_FIELDS`, `RDB$RELATION_CONSTRAINTS`, `RDB$TRIGGERS`, `RDB$PROCEDURES`, `RDB$USER_PRIVILEGES`).
- **Фактический DDL сохранён:** `.sql-audit/db_ddl_utf8.sql`
- Тела процедур, триггеров и DDL сравнивались без учёта регистра, отступов и комментариев.

> **Статус:** рабочие DDL-скрипты установки синхронизированы с БД. Разделы 1–4, 6–8 фиксируют исходные расхождения; в разделе 5 исправлена неточность первой проверки. Итог и проверка — в конце отчёта.

## 1. Структура таблиц

Структура (типы, NULL/NOT NULL, DEFAULT, PK, UNIQUE) **полностью совпадает** у файлов:
`HL_EVENTCODE.sql`, `HL_GARAGENAME.sql`, `HL_INSIDE.sql`, `HL_MESSAGES.sql`, `HL_ORGACCESS.sql`, `HL_PARAM.sql`, `HL_RESIDENT.sql`, `HL_SETTING.sql`.

Расхождения:

| Файл | В скрипте | В реальной БД |
|---|---|---|
| `HL_EVENTS.sql` | нет колонки `ID_GARAGE` | есть `ID_GARAGE INTEGER` |
| `HL_PARKING.sql` | нет колонки `MODE` | есть `MODE INTEGER` |

Фактические фрагменты DDL:

```sql
-- HL_EVENTS
CREATE TABLE HL_EVENTS (
    ...
    ID_GATE   INTEGER,
    CREATED   TIMESTAMP DEFAULT 'now',
    ID_GARAGE INTEGER,              -- отсутствует в HL_EVENTS.sql
    CONSTRAINT PK_HL_EVENTS PRIMARY KEY (ID)
);

-- HL_PARKING
CREATE TABLE HL_PARKING (
    ...
    PARENT  INTEGER,
    MODIFY  TIMESTAMP,
    MODE    INTEGER,                -- отсутствует в HL_PARKING.sql
    CONSTRAINT PK_HL_PARKING PRIMARY KEY (ID)
);
```

Колонка `HL_EVENTS.ID_GARAGE` используется в приложении: `modules/monitors/classes/controller/events.php` (join с `HL_GARAGENAME`), а `HL_PARKING.MODE` — в `modules/parkingplace/classes/Parking.php`. То есть для установки «с нуля» это не косметические расхождения.

## 2. Внешние ключи и индексы

В скриптах описаны 6 внешних ключей, которых в БД **нет**:

| Файл | Ключи |
|---|---|
| `HL_EVENTS.sql` | `FK_HL_EVENTS_1` |
| `HL_GARAGE.sql` | `FK_HL_GARAGE_1`, `FK_HL_GARAGE_2` |
| `HL_ORGACCESS.sql` | `FK_HL_ORGACCESS_1`, `FK_HL_ORGACCESS_2` |
| `HL_PLACE.sql` | `FK_HL_PLACE_1` |

У таблиц `HL_*` в БД вообще нет внешних ключей (есть только PK/UNIQUE). Все PK и UNIQUE-ограничения, наоборот, совпадают со скриптами.

Дополнительно в БД есть индекс, которого нет ни в одном SQL-файле:

```sql
CREATE INDEX IDX_HLG_GARAGENAME ON HL_GARAGE (ID_GARAGENAME);
```

Остальные индексы, включая `HL_PLACE_IDX1`, совпадают.

## 3. Триггеры

В БД есть два активных/неактивных триггера, отсутствующих в скриптах:

| Триггер | Таблица | Состояние | Назначение |
|---|---|---|---|
| `HL_PLACE_AI0` | `HL_PLACE` | ACTIVE, AFTER INSERT | если `PLACENUMBER IS NULL`, ставит `PLACENUMBER = ID` |
| `HL_EVENTS_AI0` | `HL_EVENTS` | INACTIVE, AFTER INSERT | переносит события парковки в общий журнал СКУД |

Тело `HL_PLACE_AI0` из БД:

```sql
CREATE TRIGGER HL_PLACE_AI0 FOR HL_PLACE
ACTIVE AFTER INSERT POSITION 0
AS
begin
  if (new.placenumber is null) then
    update hl_place hlp
    set hlp.placenumber = new.id
    where hlp.id = new.id;
end
```

Первый триггер (`HL_PLACE_AI0`) активен и отсутствует в `HL_PLACE.sql` — при создании таблицы по скрипту нумерация машиномест работать не будет.

Единственное расхождение по телам триггеров, которые есть и в скриптах, и в БД:

- `EVENTS_PARKING_HL.sql` / триггер `EVENTS_PARKING_HL`: в БД запрос содержит `select distinct hlp.id_parking, hlp.is_enter ...`, в скрипте — без `DISTINCT`. Остальная логика совпадает.

У всех остальных триггеров из скриптов (`HL_EVENTS_BI`, `HL_GARAGE_BI`, `HL_GARAGENAME_BI`, `HL_ORGACCESS_BI`, `HL_PARAM_BI`, `HL_PARKING_*`, `HL_PLACE_BI`, `HL_RESIDENT_*`) тела, состояние, момент срабатывания и позиция совпадают с БД.

## 4. Процедуры

Из проверяемого набора в БД есть 5 процедур: `HL_UPDATE_GARAGE_NAME`, `REGISTERPASS_HL_2`, `VALIDATEPASS_HL_PARKING`, `VALIDATEPASS_HL_PARKING_2`, `VALIDATEPASS_HL_PARKING_3`.

- **`REGISTERPASS_HL.sql`** — процедуры `REGISTERPASS_HL` в БД нет. Файл устарел; в `Checkdb::$procedureList` он также не входит. В БД остались «висячие» права `EXECUTE` на `VALIDATEPASS_HL_PARKING`/`_2` для пользователя `REGISTERPASS_HL`.
- **`VALIDATEPASS_HL_PARKING_2.sql`** — тело отличается. В скрипте разрешение на въезд включает условие «ГРЗ уже внутри»:

  ```sql
  if ((:currentcount < :cntcount) OR (:checkplaceenable=0) OR (exists (...)))
  ```

  В реальной БД это дополнительное `OR EXISTS` **закомментировано** (`/* ... */`), и выполняется только:

  ```sql
  if ((:currentcount < :cntcount) OR (:checkplaceenable = 0))
  ```

- Остальные 4 процедуры (`HL_UPDATE_GARAGE_NAME`, `REGISTERPASS_HL_2`, `VALIDATEPASS_HL_PARKING`, `VALIDATEPASS_HL_PARKING_3`) по телу и параметрам совпадают с БД.
- Права на процедуры и таблицы в целом соответствуют скриптам.

## 5. Описания (RDB$DESCRIPTION)

> Исправлено после повторной проверки: первая версия отчёта ошибочно утверждала, что в БД нет ни одного описания поля. На самом деле их 20.

Фактическое состояние:

- В БД **20 описаний полей** таблиц `HL_*`: `HL_EVENTCODE` (3), `HL_GARAGE` (2), `HL_PARAM` (13), `HL_PARKING` (2).
- В исходных скриптах было 37 описаний полей: 18 из них в БД отсутствуют, а описания `HL_PARKING.MODE` не было.
- Описания таблиц в БД есть только у `HL_EVENTCODE`, `HL_GARAGE`, `HL_PARKING`.
- Описаний процедур в БД нет.
- У триггера `HL_EVENTS_AI0` в БД есть описание.

Что сделано:

- восстановлены/сохранены 20 фактических описаний полей, 18 лишних удалены, добавлено описание `HL_PARKING.MODE`;
- удалены описания таблиц `HL_GARAGENAME`, `HL_MESSAGES`, `HL_SETTING`;
- удалены `DESCRIBE PROCEDURE`;
- добавлено описание триггера в новый скрипт `HL_EVENTS_AI0.sql`;
- `isql` Firebird 1.5 не поддерживает `DESCRIBE FIELD`, поэтому описания полей `HL_PARAM` переведены на `Update Rdb$Relation_Fields`; в `HL_PARAM.sql` добавлены `COMMIT` до и после обновления метаданных (иначе описания не сохранялись в тестовой БД).

## 6. Данные (INSERT в скриптах)

Данные в табличных скриптах и в `data/` сильно отличаются от текущей БД:

### `HL_EVENTCODE`

- В БД — 35 строк; табличный скрипт вставляет 17, `data/HL_EVENTCODE.sql` — 19.
- ID `47` из `HL_EVENTCODE.sql` в БД отсутствует.
- У ID `6`, `46`, `81` отличаются названия/цвет:
  - `6`: скрипт — «Повторный въезд на парковку» / `65535`, БД — «Повторный въезд на парковку категория доступа» / `5898050`;
  - `46`: скрипт — «Неизвестный ГРЗ», БД — «Неизвестный идентификатор»;
  - `81`: скрипт — «Проезд запрещен. Нет свободных мест в гараже», БД — «Въезд запрещен. Нет свободных мест в гараже».
- В БД есть 16 дополнительных кодов, отсутствующих в `data/HL_EVENTCODE.sql`: `7, 8, 9, 10, 11, 14, 15, 16, 17, 18, 19, 20, 40, 41, 100, 101`.

### `HL_MESSAGES`

- В БД — 15 строк с другими текстами; скрипт и `data/HL_MESSAGES.sql` вставляют 6 старых строк.
- Табличный скрипт и `data/HL_MESSAGES.sql` содержат **идентичные** INSERT-ы (6 строк). Таблица не имеет PK, поэтому загрузка данных после создания таблицы создаст дубли.
- В БД отсутствует, например, сообщение «Шмитовский, 39» из скрипта.

### `HL_RESIDENT`

- В БД одна строка: `ID=1`, `NAME='Хэдлайнер 2 (2,1-2.4)'`.
- В скрипте и в `data/HL_RESIDENT.sql` — только `ID=0`, `NAME='Все'`.
- Оба скрипта сначала удаляют `ID=0`, затем вставляют его; при загрузке в текущую БД строка `ID=0` добавится, а фактическая строка с `ID=1` не изменится.

### Двойная загрузка

`HL_EVENTCODE.sql` уже вставляет 17 строк, а `data/HL_EVENTCODE.sql` пытается вставить 19 (16 из них уже есть с теми же ID) — при установке через «создать таблицу» + «добавить данные» будет ошибка нарушения PK. Аналогично дублируются 6 сообщений `HL_MESSAGES` (PK нет). Для `HL_RESIDENT` дублирования `ID=0` не будет из-за `DELETE`, но данные всё равно не соответствуют текущей БД.

## 7. `full_script_parkresident.sql`

Это **не скрипт текущей БД**, а старый полный дамп другой/ранней базы:

- строка 6 жёстко подключается к `127.0.0.1:c:\vnii\vnii.GDB` с SYSDBA/temp;
- в скрипте 17 таблиц, в текущей БД — 91;
- вместо `HL_RESIDENT` присутствуют `HL_COUNTERS` и `HL_PLACEGROUP`;
- `HL_INSIDE` без `ID_PEP`; `HL_EVENTS` без `ID_GARAGE`; `HL_PARAM` без `CHANNEL`; `HL_PARKING` с `MAXCOUNT/PARENT SMALLINT` и без `MODIFY`/`MODE`;
- нет новых триггеров `HL_PARKING_AU0`, `HL_PARKING_BI0`, `HL_PARKING_SET_CREATED`, `HL_RESIDENT_*`, `HL_PLACE_AI0`, `HL_EVENTS_AI0`;
- есть старые `HL_COUNTERS_BI`, `HL_PLACEGROUP_BI`;
- `REGISTERPASS_HL` ещё присутствует, в текущей БД удалён.

Применять его к текущей БД как эталон нельзя.

## 8. Прочие замечания

- Файлы в `config/sql` в **смешанных кодировках**: часть сохранена в UTF-8, часть в CP1251. `isql` вызывается без `-ch`, а скрипты содержат `SET NAMES WIN1251`. UTF-8-файлы с русским текстом (например, `HL_RESIDENT.sql` с `'Все'` и `data/HL_RESIDENT.sql`) при применении могут записать кириллицу как mojibake. Кодировки файлов в этой задаче не менялись.
- `modules/setup/config/artonitparking_table.php` (не входит в `sql/`) также содержит устаревшие определения: нет `HL_RESIDENT`, `HL_EVENTS.ID_GARAGE`, `HL_PARAM.CHANNEL`, `HL_PARKING.MODE`; типы `INTEGER` там, где в БД `SMALLINT` (`HL_PARAM`, `HL_GARAGE.ID_GARAGENAME`, `HL_PLACE.ID_PARKING`); есть `HL_COUNTERS`, которого в БД нет.

## Результат синхронизации

Рабочие DDL-скрипты установки приведены к фактическому DDL БД:

- `HL_EVENTS.sql` — добавлена колонка `ID_GARAGE`, удалён отсутствующий в БД FK.
- `HL_PARKING.sql` — добавлена колонка `MODE`, добавлено описание `MODE`, удалено лишнее описание `PARENT`.
- `HL_GARAGE.sql` — удалены отсутствующие в БД FK, добавлен индекс `IDX_HLG_GARAGENAME`, удалено лишнее описание `ID_GARAGENAME`.
- `HL_ORGACCESS.sql`, `HL_PLACE.sql` — удалены отсутствующие в БД FK; в `HL_PLACE.sql` добавлен активный триггер `HL_PLACE_AI0`.
- `EVENTS_PARKING_HL.sql` — в тело триггера добавлен `DISTINCT`.
- `VALIDATEPASS_HL_PARKING_2.sql` — активное условие приведено к БД (лишний `OR EXISTS` убран).
- `REGISTERPASS_HL.sql` — удалён: процедуры `REGISTERPASS_HL` в БД нет.
- `HL_EVENTS_AI0.sql` — добавлен новый скрипт неактивного триггера; `Checkdb::$triggerList` дополнен.
- Описания таблиц/полей/процедур синхронизированы с БД; для `HL_PARAM` использованы `UPDATE RDB$RELATION_FIELDS` с `COMMIT`, так как `DESCRIBE FIELD` не поддерживается isql Firebird 1.5.
- В 11 скриптов добавлен отсутствующий перевод строки в конце файла: без него isql 1.5 завершался ошибкой `Expected end of statement, encountered EOF`.

**Проверка:** на отдельной копии БД (метаданные реальной БД, затем удалены HL-объекты) последовательно выполнены все 19 рабочих скриптов — ошибок нет. Сравнение полученной схемы с фактической БД дало **0 расхождений** по колонкам/defaults, ограничениям, индексам, триггерам, процедурам, параметрам, правам, описаниям и генераторам.

Не менялись (это не DDL-объекты/вне рабочего набора установки):

- `INSERT`-данные в табличных скриптах и каталог `data/` — это DML;
- `full_script_parkresident.sql` — устаревший полный дамп другой БД, модулем установки не используется;
- `modules/setup/config/artonitparking_table.php` — PHP-массив, не `.sql`-скрипт, также содержит устаревшие определения.
