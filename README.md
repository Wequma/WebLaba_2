<div align="center">

# 📚 Електронна бібліотека

**Каталог книг на Symfony: сайт на Twig, JSON API, адмінка EasyAdmin і Python-клієнти**

![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.2-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4%20LTS-000000?logo=symfony&logoColor=white)
![Doctrine](https://img.shields.io/badge/Doctrine-ORM%203-FC6A31)
![EasyAdmin](https://img.shields.io/badge/EasyAdmin-5-4F46E5)
![SQLite](https://img.shields.io/badge/SQLite-3-003B57?logo=sqlite&logoColor=white)
![Python](https://img.shields.io/badge/Python-%E2%89%A5%203.10-3776AB?logo=python&logoColor=white)
![Windows](https://img.shields.io/badge/Windows-10%2F11-0078D6?logo=windows&logoColor=white)

</div>

---

## 📖 Тема

Атестація-2 з курсу «Серверні веб-технології»: власний вебсервіс на Symfony на тему «Електронна книга». Каталог української класики, у якому в кожної книги є автор.

- **Автор → Книги**: дві пов'язані сутності Doctrine (`Author` 1 — N `Book`), таблиці створюють міграції.
- **Сайт на Twig**: список книг, сторінка книги `/book/{slug}`, інформація про автора `/author/{slug}`, пошук за назвою.
- **Адмінка EasyAdmin**: CRUD для книг і авторів, закрита входом (`ROLE_ADMIN`).
- **JSON API**, який читає консольний Python-клієнт (як в Атестації-1).
- **Бонуси**: Python-клієнт входить в адмінку через сесію (як у демо з лаби 12), валідація полів, пошук і фільтр через QueryBuilder.

## 🏗 Архітектура

```mermaid
flowchart LR
    B["🌐 Браузер"] -- "HTML" --> S["SiteController<br/>Twig"]
    B -- "форма входу,<br/>сесія PHPSESSID" --> A["EasyAdmin<br/>/admin"]
    C["🐍 client.py"] -- "GET /api/..." --> J["ApiController<br/>JSON"]
    P["🐍 admin_client.py"] -- "POST /login + cookies" --> A
    S --> R["Репозиторії<br/>QueryBuilder"]
    J --> R
    A --> D
    R --> D[("🗄 SQLite<br/>var/data.db")]
```

### Схема бази даних

```mermaid
erDiagram
    AUTHOR ||--o{ BOOK : "написав"
    AUTHOR {
        int id PK
        string name
        string slug UK
        int birth_year
        int death_year
        text bio
    }
    BOOK {
        int id PK
        string title
        string slug UK
        int author_id FK
        int year "рік першого видання"
        string genre
        int pages
        text description
    }
    USER {
        int id PK
        string email UK
        json roles
        string password "лише хеш"
    }
```

`Book.author` — це `ManyToOne`, `Author.books` — зворотний `OneToMany`. Структуру створюють міграції з теки `migrations/`: ручного SQL у проєкті немає.

## 🚀 Як запустити (Windows)

### Вимоги

- PHP ≥ 8.2 з розширеннями `pdo_sqlite`, `openssl`, `zip`, `mbstring` (перевірка: `php -m`)
- [Composer](https://getcomposer.org/download/)
- [Symfony CLI](https://symfony.com/download) — за бажанням, для `symfony serve`
- Python ≥ 3.10
- Git

Найпростіше поставити все через [Scoop](https://scoop.sh/) у PowerShell:

```powershell
scoop install php composer symfony-cli python git
```

Окремий сервер БД не потрібен: SQLite зберігає все в одному файлі `var\data.db`.

### Швидкий запуск одним скриптом

```powershell
git clone https://github.com/Wequma/WebLaba_2.git
cd WebLaba_2
powershell -ExecutionPolicy Bypass -File run_local.ps1
```

Скрипт перевірить PHP і за потреби ввімкне розширення в `php.ini` (зі збереженням копії `php.ini.bak`). Далі він поставить Composer, якщо його немає, і виконає всі кроки нижче. Від вас потрібні лише email і пароль адміністратора.

### Покроково вручну

```powershell
# 1. Залежності
composer install

# 2. Локальний секрет (файл .env.local не комітиться)
$secret = php -r "echo bin2hex(random_bytes(16));"
Set-Content .env.local "APP_SECRET=$secret" -Encoding ascii

# 3. Таблиці — міграціями
php bin/console doctrine:migrations:migrate --no-interaction

# 4. Початкові дані з data/books.json (7 авторів, 12 книг)
php bin/console app:books:import

# 5. Адміністратор: email і пароль питає консоль, пароль вводиться приховано
php bin/console app:admin:create

# 6. Сервер
symfony serve
# або без Symfony CLI:
php -S 127.0.0.1:8000 -t public
```

> `.env.local` створюйте саме через `Set-Content -Encoding ascii`. Звичайне `echo ... > .env.local` у Windows PowerShell 5 зберігає файл в UTF-16, і Symfony його не прочитає.

Далі відкрийте:

| Адреса | Що там |
|--------|--------|
| http://127.0.0.1:8000/ | список книг, пошук за назвою, фільтр за автором |
| http://127.0.0.1:8000/book/zakhar-berkut | сторінка книги |
| http://127.0.0.1:8000/author/ivan-franko | інформація про автора та його книги |
| http://127.0.0.1:8000/api/books | JSON API |
| http://127.0.0.1:8000/admin | адмінка (спершу відкриється `/login`) |

## 🔌 JSON API

| Метод | URL | Опис |
|-------|-----|------|
| `GET` | `/api` | що вміє API |
| `GET` | `/api/books` | список книг |
| `GET` | `/api/books/{id}` | одна книга за ID (`404`, якщо немає) |
| `GET` | `/api/authors` | автори з кількістю книг |
| `GET` | `/api/authors/{id}` | автор, біографія і список його книг |

Параметри `/api/books` (можна комбінувати):

| Параметр | Приклад | Опис |
|----------|---------|------|
| `q` | `?q=беркут` | пошук за назвою книги (без урахування регістру) |
| `author` | `?author=ivan-franko` | фільтр за slug автора |

```powershell
curl.exe "http://127.0.0.1:8000/api/books/3"
```

```json
{
    "id": 3,
    "title": "Захар Беркут",
    "slug": "zakhar-berkut",
    "author": "Іван Франко",
    "author_id": 2,
    "year": 1883,
    "genre": "Повість",
    "pages": 200,
    "description": "Історична повість про боротьбу карпатської громади з монголо-татарами у XIII столітті.",
    "url": "/book/zakhar-berkut"
}
```

## 🐍 Python-клієнти

### `client/client.py` — читає JSON API

Лише стандартна бібліотека, як в Атестації-1. Меню: усі книги, пошук за назвою, книга за ID, інформація про автора.

```powershell
python client\client.py
```

### `client/admin_client.py` — входить в адмінку через сесію

1. `GET /admin` без входу → `302` на `/login`.
2. `GET /login` → бере CSRF-токен з прихованого поля форми.
3. `POST /login` з email, паролем і токеном → сервер запам'ятовує вхід у сесії, клієнту лишається cookie `PHPSESSID`.
4. Тією ж `requests.Session()` читає таблицю `/admin/book`, проходить усі сторінки за посиланням `rel="next"` і друкує книги.

Пароль запитує `getpass` (не відображається і ніде не зберігається).

```powershell
python -m pip install -r client\requirements.txt
python client\admin_client.py
```

## 🛡 Безпека

- Адмінку закривають два рівні: `access_control` у `config/packages/security.yaml` і `#[IsGranted('ROLE_ADMIN')]` на `DashboardController`.
- Паролі зберігаються лише як хеш (`password_hashers: auto`). Адміністратора створює консольна команда, тож пароля немає ні в коді, ні в репозиторії.
- CSRF-токени у формі входу та у формах EasyAdmin; `login_throttling` обмежує 5 спроб входу.
- `.env.local`, `vendor/` і `var/` (разом з базою) — у `.gitignore`.

## ✅ Валідація

Правила описані атрибутами `Assert` на сутностях і діють і в адмінці, і в команді імпорту:

- **Book**: назва 2–150 символів, slug лише `a-z0-9-` та унікальний (`UniqueEntity`), рік 1000–2030, жанр обов'язковий, кількість сторінок більша за нуль, автор обов'язковий.
- **Author**: ім'я 2–100 символів, унікальний slug, рік смерті пізніше за рік народження (`#[Assert\Callback]`).

Помилки показуються українською під полями форми.

## 📁 Структура

```
├── bin/console
├── client/
│   ├── client.py              # консольний клієнт JSON API
│   ├── admin_client.py        # вхід в адмінку через сесію
│   └── requirements.txt
├── config/                    # security.yaml, doctrine.yaml, маршрути EasyAdmin, …
├── data/books.json            # початкові дані для app:books:import
├── migrations/                # Version…180000 — author і book, Version…190000 — user
├── public/
│   ├── index.php              # єдина точка входу
│   └── css/app.css
├── run_local.ps1              # запуск у Windows одним скриптом
├── src/
│   ├── Command/               # app:admin:create, app:books:import
│   ├── Controller/
│   │   ├── Admin/             # DashboardController, BookCrudController, AuthorCrudController
│   │   ├── ApiController.php
│   │   ├── SecurityController.php
│   │   └── SiteController.php
│   ├── Entity/                # Author, Book, User
│   └── Repository/            # QueryBuilder: search(), withBooksCount()
└── templates/                 # base, site/index, site/book, site/author, security/login
```

## 🛠 Технології

PHP · Symfony 7.4 LTS · Doctrine ORM і Migrations · Twig · EasyAdmin 5 · SQLite · Python (urllib, requests)
