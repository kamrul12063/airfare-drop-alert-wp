# Airfare Drop Alert: WordPress plugin ✈️

[![tests](https://github.com/kamrul12063/airfare-drop-alert-wp/actions/workflows/tests.yml/badge.svg)](https://github.com/kamrul12063/airfare-drop-alert-wp/actions/workflows/tests.yml) ![PHP](https://img.shields.io/badge/PHP-7.4%20%7C%208.3-777BB4?logo=php&logoColor=white) ![WordPress](https://img.shields.io/badge/WordPress-plugin-21759B?logo=wordpress&logoColor=white) ![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)

WordPress backend for [airfare-drop-alert](https://github.com/kamrul12063/airfare-drop-alert),
built for a **travel agency** that tracks many customers' tickets.

## Screenshots

| Tickets | Price history |
| --- | --- |
| ![Tickets](docs/tickets.jpg) | ![Price history](docs/price-history.jpg) |

*Test run on WordPress 7.1: the DAC→YYZ ticket dropped below the price paid; net saving after the change fee is 101 USD.*

## Features

- **Tickets:** add customers' bought tickets (route, date, exact flights, cabin, price paid, change fee, Telegram chat). The list shows latest price, net saving and alerts sent.
- **Price history:** a chart per ticket of price vs. price paid, plus every check and alert message
- **Alert rules in Settings:** minimum % drop and minimum **net** saving (paid − today − change fee)
- **No repeated alerts:** after an alert, it only alerts again when the price drops further
- **REST API** for the Python checker
- `afd_price_drop` action hook, e.g. to email the agent

## REST API (`/wp-json/airfare/v1`, header `X-Api-Key`)

| Method | Path | |
|---|---|---|
| GET | `/tickets` | upcoming tickets to check |
| POST | `/checks` | `{ticket_id, price}` → `{net_saving, send_alert, message}` |

## Connect the Python checker

```bash
cd src
python -m airfare check-wp --wp https://your-site.com --key <API key> --provider amadeus
```

Run it every 6–12 hours (cron / Task Scheduler). The checker gets the price from
the official API, WordPress stores it and decides the alert, and the checker
sends the Telegram message.

## Install

Copy the folder to `wp-content/plugins/airfare-drop-alert` and activate it.

## Tests

```
php tests/test-logic.php
```

> **Tested** on WordPress 7.1 / PHP 8.3 / MySQL 8.4 with plain permalinks. If pretty permalinks are off, use
> `https://your-site/?rest_route=/<namespace>/<path>` instead of `/wp-json/...`. The bundled Python clients already do this.
