#!/usr/bin/env python3
"""Вхід в адмінку електронної бібліотеки (EasyAdmin) через сесію (за демо з лаби 12, login_check.py).

Що відбувається:
  1. requests.Session() — клієнтський «кошик» для cookies (ще не вхід).
  2. GET /admin без входу → 302 на /login: адмінка закрита ROLE_ADMIN.
  3. GET /login → HTML-форма з прихованим полем _csrf_token.
  4. POST /login з email, паролем і CSRF-токеном → сервер звіряє пароль з хешем
     і запам'ятовує вхід у серверній сесії; у нас лишається лише cookie PHPSESSID.
  5. GET /admin/book з тією ж сесією → HTML-таблиця EasyAdmin; розбираємо її
     і йдемо за посиланням rel="next" на наступні сторінки.

Пароль НЕ зберігається в коді: його питає getpass (символи не видно).

Встановлення:  python -m pip install requests
Запуск (Windows): python client\\admin_client.py [http://127.0.0.1:8000]
"""

import base64
import getpass
import os
import re
import secrets
import sys
from html.parser import HTMLParser
from urllib.parse import urljoin, urlparse

import requests

BASE = (sys.argv[1] if len(sys.argv) > 1 else os.environ.get("BASE", "http://127.0.0.1:8000")).rstrip("/")


class BookListParser(HTMLParser):
    """Дістає з таблиці EasyAdmin назви, авторів і роки книг та посилання на наступну сторінку."""

    COLUMNS = ("title", "author", "year")

    def __init__(self):
        super().__init__()
        self.rows = []
        self.next_page = None
        self.row = None          # поточний рядок таблиці (dict) або None
        self.column = None       # колонка, текст якої зараз читаємо
        self.buffer = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "tr" and "data-id" in a:                       # рядок із записом
            self.row = {"id": a["data-id"]}
        elif tag == "td" and self.row is not None and a.get("data-column") in self.COLUMNS:
            self.column = a["data-column"]
            self.buffer = []
        elif tag == "a" and a.get("rel") == "next":              # пагінація EasyAdmin
            self.next_page = a.get("href")

    def handle_data(self, data):
        if self.column:
            self.buffer.append(data)

    def handle_endtag(self, tag):
        if tag == "td" and self.column:
            self.row[self.column] = " ".join("".join(self.buffer).split())
            self.column = None
        elif tag == "tr" and self.row is not None:
            self.rows.append(self.row)
            self.row = None


def csrf_from_form(session, html):
    """Повертає CSRF-токен для POST /login.

    Звичайний (stateful) токен лежить у value прихованого поля — беремо як є.
    Якщо там лише маркер 'csrf-token' (stateless CSRF, як у проєкті rozklad),
    робимо те, що в браузері робить csrf_protection_controller.js: генеруємо
    випадковий токен і кладемо пару cookie з тим самим значенням.
    """
    match = re.search(r'<input[^>]*name=["\']_csrf_token["\'][^>]*value=["\']([^"\']*)["\']', html)
    if not match:
        raise RuntimeError("На сторінці входу не знайдено поле _csrf_token.")
    value = match.group(1)
    if re.fullmatch(r"[a-zA-Z0-9_-]{1,32}", value) and value.endswith("token"):   # маркер, а не токен
        token = base64.urlsafe_b64encode(secrets.token_bytes(18)).decode("ascii")
        prefix = "__Host-" if urlparse(BASE).scheme == "https" else ""
        opts = {"path": "/", "secure": bool(prefix)}
        if not prefix:
            opts["domain"] = urlparse(BASE).hostname
        session.cookies.set(f"{prefix}{value}_{token}", value, **opts)
        return token
    return value


def main():
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")   # кирилиця в консолі Windows
    session = requests.Session()

    # Крок 2: без входу адмінка нас не пускає
    try:
        r = session.get(f"{BASE}/admin", allow_redirects=False, timeout=5)
    except requests.ConnectionError:
        sys.exit(f"Не вдалося підключитися до {BASE}. Чи запущено сервер (symfony serve)?")
    print(f"GET /admin без входу → {r.status_code} {r.headers.get('Location', '')}")

    # Крок 3: форма входу
    login_page = session.get(f"{BASE}/login", timeout=5)
    csrf_token = csrf_from_form(session, login_page.text)

    email = input("Email адміністратора: ").strip()
    password = getpass.getpass("Пароль: ")          # не друкується і не зберігається

    # Крок 4: надсилаємо форму як звичайний браузер (application/x-www-form-urlencoded)
    r = session.post(
        f"{BASE}/login",
        data={"_username": email, "_password": password, "_csrf_token": csrf_token},
        allow_redirects=False,
        timeout=5,
    )
    print(f"POST /login → {r.status_code} {r.headers.get('Location', '')}")
    if urlparse(r.headers.get("Location", "")).path.rstrip("/") == "/login":
        sys.exit("Вхід не вдався: неправильний email або пароль.")

    r = session.get(f"{BASE}/admin", allow_redirects=False, timeout=5)
    print(f"GET /admin після входу → {r.status_code} (cookies: {', '.join(c.name for c in session.cookies)})")

    # Крок 5: читаємо список книг з адмінки, сторінка за сторінкою
    url, visited, books = f"{BASE}/admin/book", set(), []
    while url:
        if url in visited:
            raise RuntimeError("Пагінація повернулася на вже відвідану сторінку.")
        visited.add(url)
        page = session.get(url, timeout=5)
        page.raise_for_status()
        if urlparse(page.url).path == "/login":
            sys.exit("Сесія не спрацювала: адмінка знову відправила на /login.")
        parser = BookListParser()
        parser.feed(page.text)
        books.extend(parser.rows)
        url = urljoin(page.url, parser.next_page) if parser.next_page else None

    print(f"\nКниги в адмінці (сторінок: {len(visited)}, записів: {len(books)}):")
    for b in books:
        print(f"  #{b['id']:<3} {b.get('title', '?'):<26} {b.get('author', ''):<24} {b.get('year', '')}")

    # Вихід: сервер забуває сесію
    session.get(f"{BASE}/logout", allow_redirects=False, timeout=5)
    print("\nВийшли з адмінки (/logout).")


if __name__ == "__main__":
    main()
