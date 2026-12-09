# Учет рабочих мест, заявки и график обходов

Laravel 11 · Blade · Bootstrap 5 (CDN) · SQLite по умолчанию (MySQL по желанию).

## Запуск (Laragon / любой компьютер с PHP 8.2+ и Composer)

```bash
composer install
php artisan migrate --seed
php artisan serve
```

Откройте http://localhost:8000. Файл `.env` уже есть (ключ приложения сгенерирован, база — `database/database.sqlite`).
Если `.env` потерялся: `copy .env.example .env`, затем `php artisan key:generate`, и создайте пустой файл `database/database.sqlite`.

### MySQL (phpMyAdmin)
Создайте базу `workplaces`, в `.env` замените `DB_CONNECTION=sqlite` на блок `mysql` из `.env.example`, затем `php artisan migrate --seed`.

## Демо-пользователи (создаются сидером — смените пароли!)

| Роль | Логин | Пароль |
|---|---|---|
| Инженер | admin | admin123 |
| Техник | tech1 / tech2 | tech123 |
| Преподаватель | teacher1 | teacher123 |

Без демо-данных: `php artisan migrate`, затем `php artisan tinker` и
`$u = new App\Models\User; $u->forceFill(['name'=>'Админ','login'=>'admin','password'=>Hash::make('пароль'),'role'=>'engineer'])->save();`

## Вкладки и роли

- **График обходов** (инженер, техник) — график на день, назначение обходов, выполнение, история.
- **Заявки** (все) — преподаватель сообщает о неисправностях, техник и инженер обрабатывают.
- **Аудитории** — у инженера полное управление, у остальных — просмотр доступных аудиторий.
- **Отчеты** (инженер) — сводка и выгрузка в CSV для Excel.
- **Сканирование** (инженер) — импорт отчета AIDA64 (текст/CSV) в карточку компьютера; ОЗУ берется физическая.
- Меню пользователя: «Пользователи и роли» (инженер) — создание пользователей, роли, аудитории преподавателя.

Новая роль добавляется в `app/Support/Access.php`.

## Тесты

```bash
php artisan test
```
