#!/usr/bin/env python3
"""Консольний клієнт для JSON API електронної бібліотеки (Symfony).

Як в Атестації-1: меню в терміналі, дані беремо локальними HTTP-запитами.
Працює лише на стандартній бібліотеці Python — нічого встановлювати не треба.

Запуск (Windows):  python client\\client.py [http://127.0.0.1:8000]
"""

import json
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE_URL = "http://127.0.0.1:8000"


def fetch(path, params=None):
    """GET-запит до API; повертає розібраний JSON або None, якщо сталася помилка."""
    url = BASE_URL + path
    if params:
        clean = {k: v for k, v in params.items() if v not in (None, "")}
        if clean:
            url += "?" + urllib.parse.urlencode(clean)
    try:
        with urllib.request.urlopen(url, timeout=5) as resp:
            return json.loads(resp.read().decode("utf-8"))
    except urllib.error.HTTPError as e:
        # Сервер відповів кодом 4xx/5xx — показуємо текст помилки з JSON
        try:
            msg = json.loads(e.read().decode("utf-8")).get("error", e.reason)
        except Exception:
            msg = e.reason
        print(f"Помилка {e.code}: {msg}")
    except urllib.error.URLError:
        print(f"Не вдалося підключитися до {BASE_URL}. Чи запущено сервер (symfony serve)?")
    return None


def print_books(books):
    if not books:
        print("Нічого не знайдено.")
        return
    print(f"{'ID':<4}{'Назва':<26}{'Автор':<24}{'Рік':<6}{'Жанр'}")
    print("-" * 74)
    for b in books:
        print(f"{b['id']:<4}{b['title'][:25]:<26}{b['author'][:23]:<24}{b['year']:<6}{b['genre']}")


def list_books():
    data = fetch("/api/books")
    if data:
        print_books(data["data"])
        print(f"Усього: {data['count']}")


def search_books():
    q = input("Частина назви книги: ").strip()
    data = fetch("/api/books", {"q": q})
    if data:
        print_books(data["data"])


def show_book():
    bid = input("Введіть ID книги: ").strip()
    if not bid.isdigit():
        print("ID має бути числом.")
        return
    b = fetch(f"/api/books/{bid}")
    if b:
        print(f"\n«{b['title']}» ({b['year']})")
        print(f"  Автор:    {b['author']}")
        print(f"  Жанр:     {b['genre']}")
        print(f"  Сторінок: {b['pages'] or '—'}")
        print(f"  Опис:     {b['description'] or '—'}")
        print(f"  Сторінка: {BASE_URL}{b['url']}")


def show_author():
    authors = fetch("/api/authors")
    if not authors:
        return
    print("\nАвтори:")
    for i, a in enumerate(authors["data"], start=1):
        print(f"  {i}. {a['name']} ({a['books_count']} кн.)")
    choice = input("Номер автора: ").strip()
    if not choice.isdigit() or not 1 <= int(choice) <= len(authors["data"]):
        print("Немає такого номера.")
        return
    a = fetch(f"/api/authors/{authors['data'][int(choice) - 1]['id']}")
    if a:
        years = f"{a['birth_year']}–{a['death_year'] or ''}" if a["birth_year"] else ""
        print(f"\n{a['name']} {f'({years})' if years else ''}")
        print(f"  {a['bio'] or ''}")
        print("  Книги:")
        for b in a["books"]:
            print(f"    • {b['title']} ({b['year']})")


MENU = {
    "1": ("Усі книги", list_books),
    "2": ("Пошук за назвою", search_books),
    "3": ("Інформація про книгу за ID", show_book),
    "4": ("Інформація про автора", show_author),
    "0": ("Вихід", None),
}


def main():
    global BASE_URL
    if len(sys.argv) > 1:
        BASE_URL = sys.argv[1].rstrip("/")
    # У консолі Windows кирилиця може ламатися — просимо Python писати в UTF-8
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    while True:
        print("\n=== Електронна бібліотека: API ===")
        for key, (title, _) in MENU.items():
            print(f"{key}. {title}")
        try:
            choice = input("Ваш вибір: ").strip()
        except EOFError:
            break
        if choice == "0":
            print("До побачення!")
            break
        action = MENU.get(choice)
        if action:
            action[1]()
        else:
            print("Невірний пункт меню.")


if __name__ == "__main__":
    main()
