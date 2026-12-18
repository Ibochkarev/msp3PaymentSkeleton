# msp3PaymentSkeleton

Образец платёжного дополнения для [MiniShop3](https://github.com/modx-pro/MiniShop3) на MODX Revolution 3.

[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.2-777bb4?style=flat-square)](https://www.php.net/)
[![MODX](https://img.shields.io/badge/MODX-3.x-1f8ceb?style=flat-square)](https://modx.com/)
[![MiniShop3](https://img.shields.io/badge/MiniShop3-%3E%3D1.14.0--beta1-2f9e44?style=flat-square)](https://github.com/modx-pro/MiniShop3)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue?style=flat-square)](core/components/msp3paymentskeleton/docs/license.txt)

MODX Revolution 3 + MiniShop3 payment extra skeleton.

Копируете репозиторий, запускаете `bin/init.php`, заполняете блоки `// PROVIDER:`.

Ядро ждёт класс `Payment` с `PaymentWebhookHandlerInterface` и сервис `ms3_payment_lifecycle`. Провайдер не пишет `status_id`. Статус заказа после оплаты, отказа и возврата задают настройки MiniShop3 (`ms3_status_paid`, `ms3_payment_on_failed_status`, `ms3_payment_on_refunded_status`).

## Возможности

- Оплата по ссылке через `send()`
- Webhook ядра и запасной URL пакета для кабинетов с одним URL
- Lifecycle попыток: `ms3_payment_lifecycle`
- Вкладка заказа: попытки, возврат, отмена, синхронизация
- Чеки 54-ФЗ
- Секреты в `msPayment.properties`

## Требования

- PHP 8.2+
- MODX Revolution 3.0+
- MiniShop3 >= 1.14.0-beta1 (ветка `beta`)

## Быстрый старт

```bash
cp -R msp3PaymentSkeleton ../msp3MyPay
cd ../msp3MyPay
php bin/init.php --name=msp3MyPay --provider=MyPay
```

Опциональные модули: `--keep=second-method,bindings,receipts-extra`. Все флаги: [docs/setup.md](docs/setup.md).

## Документация

- [Установка и настройка](docs/setup.md)
- [Архитектура](docs/architecture.md)
- [Интеграция с MiniShop3](docs/ms3-integration.md)
- [Перенос API провайдера](docs/provider-porting.md)
- [Вкладка менеджера и чек](docs/manager-tab.md)
- [Разбор сбоев](docs/troubleshooting.md)
- [Чек-лист перед релизом](docs/checklist.md)
- [Опциональные модули](optional/README.md)
- [Changelog](core/components/msp3paymentskeleton/docs/changelog.txt)

## Лицензия

GPL-2.0-or-later. См. [license.txt](core/components/msp3paymentskeleton/docs/license.txt).
