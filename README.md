# Web Security Lab

Three classic web vulnerabilities in PHP, each with a vulnerable version, a fixed version and an automated test that replays the attack.

| Vulnerability | Attack | Fix |
|---|---|---|
| SQL injection | Log in as admin without the password | Prepared statements, hashed passwords |
| Stored XSS | Run JavaScript in the visitors' browser | Output escaping, Content Security Policy |
| CSRF | Change the email address of a logged-in user | Secret token per session, SameSite cookie |

**This code is vulnerable on purpose. Never put it online.** The pages only answer requests from the local computer.

## Screenshots

The same input, `admin' --`, on both versions of the login page:

| Vulnerable: logged in as admin | Fixed: rejected |
|---|---|
| ![Vulnerable version](docs/vulnerable.png) | ![Fixed version](docs/secure.png) |

## How to run it

Requires PHP 8.1 or later with `pdo_sqlite` (included in XAMPP). No database to install.

```bash
php -S 127.0.0.1:8000 -t public
```

Open http://127.0.0.1:8000, then switch between the two versions of each page.

## Tests

```bash
php tests/run.php
```

The 9 checks start a local server with a temporary database. They confirm that each attack works on the vulnerable version and fails on the fixed one.

## Structure

```
public/   one page per vulnerability
src/      database, escaping and the two login functions
tests/    replayed attacks
```

## Author

Lina Mbarek, Computer Science student at ISIMG, [LinkedIn](https://www.linkedin.com/in/lina-mbarek-824173386)
