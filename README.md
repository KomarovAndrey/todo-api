# Todo API

REST API для управления списком задач (To-Do List). Реализовано на Laravel + SQLite, с валидацией через Form Requests, форматированием ответа через API Resources, типобезопасным статусом-enum и feature-тестами.

## Стек

- PHP 8.3
- Laravel (см. `composer.json`)
- SQLite (нулевая настройка)
- PHPUnit для тестов

## Установка и запуск

```bash
git clone <repo-url> todo-api
cd todo-api

composer install
cp .env.example .env
php artisan key:generate

php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate

php artisan serve
```

API будет доступен по адресу `http://127.0.0.1:8000/api`.

## Запуск тестов

```bash
php artisan test
```

Тесты используют in-memory SQLite (см. `phpunit.xml`), не трогают основную БД.

## Эндпоинты

| Метод  | URL               | Описание                        | Коды ответа         |
|--------|-------------------|---------------------------------|---------------------|
| POST   | `/api/tasks`      | Создать задачу                  | 201, 422            |
| GET    | `/api/tasks`      | Список задач (с пагинацией)     | 200                 |
| GET    | `/api/tasks/{id}` | Получить одну задачу            | 200, 404            |
| PUT    | `/api/tasks/{id}` | Обновить задачу                 | 200, 404, 422       |
| DELETE | `/api/tasks/{id}` | Удалить задачу                  | 204, 404            |

### Поля задачи

- `title` — string, обязательное, до 255 символов.
- `description` — string, необязательное.
- `status` — enum: `pending` (по умолчанию), `in_progress`, `done`.

## Примеры запросов

### Создать задачу

```bash
curl -X POST http://127.0.0.1:8000/api/tasks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"title":"Buy milk","description":"Two litres","status":"pending"}'
```

Ответ (201):

```json
{
  "data": {
    "id": 1,
    "title": "Buy milk",
    "description": "Two litres",
    "status": "pending",
    "created_at": "2026-04-30T05:51:23+00:00",
    "updated_at": "2026-04-30T05:51:23+00:00"
  }
}
```

### Список задач

```bash
curl http://127.0.0.1:8000/api/tasks -H "Accept: application/json"
```

Ответ (200) включает `data`, `links`, `meta` для пагинации.

### Получить одну задачу

```bash
curl http://127.0.0.1:8000/api/tasks/1 -H "Accept: application/json"
```

### Обновить задачу

```bash
curl -X PUT http://127.0.0.1:8000/api/tasks/1 \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"title":"Buy almond milk","status":"done"}'
```

### Удалить задачу

```bash
curl -X DELETE http://127.0.0.1:8000/api/tasks/1 -H "Accept: application/json"
```

Ответ: `204 No Content`.

### Ошибка валидации

```bash
curl -X POST http://127.0.0.1:8000/api/tasks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{}'
```

Ответ (422):

```json
{
  "message": "The title field is required.",
  "errors": {
    "title": ["The title field is required."]
  }
}
```

## Архитектура

```
app/
  Enums/TaskStatus.php           # pending | in_progress | done
  Models/Task.php                # Eloquent с cast статуса в enum
  Http/
    Controllers/Api/TaskController.php   # 5 RESTful методов
    Requests/StoreTaskRequest.php        # валидация POST
    Requests/UpdateTaskRequest.php       # валидация PUT
    Resources/TaskResource.php           # формат JSON-ответа
database/
  migrations/..._create_tasks_table.php
  factories/TaskFactory.php
routes/api.php                   # Route::apiResource('tasks', ...)
tests/Feature/TaskApiTest.php    # 7 feature-тестов
```

## Решения

- **`Route::apiResource`** — все 5 RESTful маршрутов одной строкой.
- **Form Requests** — валидация вне контроллера.
- **API Resource** — единый формат ответа, ISO 8601 даты.
- **Enum статусов** — типобезопасность, защита БД от мусорных значений.
- **Route Model Binding** — автоматический 404 при ненайденном `id`.
- **Кастомный обработчик `ModelNotFoundException` в `bootstrap/app.php`** — чистый JSON `{"message":"Resource not found."}` вместо стек-трейса.
