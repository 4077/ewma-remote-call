# ewma-remote-call — удалённые вызовы между окружениями

- **Namespace:** `ewma\remoteCall`
- **Путь:** `modules/ewma-remote-call`
- **Тип:** master
- **Хелпер:** `remote($envName)` → `\ewma\remoteCall\Remote::getInstance($envName)`
- **Зависимости:** `guzzlehttp/guzzle` (HTTP-клиент), ядро (`Config`, env, шифрование `xj64`, `appc`), `std\logs`, `ewma-access` (токен).

## Назначение

Вызов узлов **на другом окружении** (другом сервере/инсталляции) так, как будто они локальные. Если целевое окружение совпадает с текущим — вызов идёт локально, иначе — шифрованным POST-запросом на `/remote-call` целевого сервера.

## Модель и схемы

| Таблица | Модель | Поля |
|---|---|---|
| `ewma_remote_call_connections` | `ewma\remoteCall\models\Connection` | id, env_id, host, ssl, key |

`Connection::env()` → `ewma\apps\models\Env` (модуль `ewma-apps`).

## Сервисный слой

`Remote` (синглтон по env):

- создаётся по env-конфигу `remote-call` (`ssl`, `host`) из `app()->getEnvConfig($envFullName, 'remote-call')`; URL = `<scheme>://<host>/remote-call/`;
- `isConfigured()`, `isCurrent()`, `getKey()`;
- `call($path, $data)` / `async($path, $data)`:
  - если `isCurrent()` → локально (`appc($path, $data)` / `appc()->async(...)`);
  - иначе `performRemoteCall`: сериализует `{call, async, caller_env}` через `xj64_`, шлёт POST (`GuzzleHttp\Client`, `verify=false`) на `/remote-call` с cookie, разбирает ответ (`_xj64`), логирует в `logs/ewma/remote_call`.

Хелпер `remote($env)` возвращает `Remote`, только если он сконфигурирован.

## Приём стороны (`-/controllers`)

- `router.php` — роут берёт настройку из `dataSets()->get('ewma/remoteCall:')` (поле `route`) → `handler:handle`.
- `handler.php` — `handle()`: читает поле `data`, проверяет, что фича включена (`config remote-call/enabled`), расшифровывает, выполняет `appc()->_call($callData)->perform()` или `->async()`, возвращает `xj64_`-ответ `{errors, content}`.
- `auth.php` — `getUserToken(login, pass)` (проверка пароля, возврат токена) для авторизации межсерверных вызовов.
- `main.php` — `call`/`asyncCall` (source/target).

## Конфигурация

В env-конфиге окружения:
```php
'remote-call' => ['enabled' => true, 'host' => '...', 'ssl' => true],
```
Приём разрешён, только если `remote-call/enabled` включён (иначе ответ `server with env=... disabled`).

## Интеграции

- **`ewma-call-center`**: категории «Телепортаторы» (`local → crm/dev/prod/...`) запускают команды на другом окружении.
- **`ewma-access`**: токен для авторизации вызовов.

## Ограничения / замечания

- `verify=false` у Guzzle (не проверяет TLS) — самоподписанные сертификаты; в TODO отмечено, что «не работает с самоподписными» в некоторых конфигурациях.
- «Не резолвит локальные адреса» (нужен nginx вместо hosts) — тоже в TODO.
- Авторизация/токены помечены `todo` в комментариях `Remote`.
- Схема `Connection`/`Env` — часть более широкой подсистемы apps/envs (`ewma-apps`), здесь не документируется.
