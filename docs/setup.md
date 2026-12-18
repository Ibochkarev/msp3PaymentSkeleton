# Установка и настройка

Назад: [README](../README.md). Смежные страницы: [архитектура](architecture.md), [интеграция с MiniShop3](ms3-integration.md), [вкладка менеджера](manager-tab.md).

## Совместимость

| Что | Версия |
|---|---|
| MODX Revolution | 3.0+ |
| MiniShop3 | >= 1.14.0-beta1 |
| PHP | 8.2+ |
| HTTP в образце | `file_get_contents`, не `curl_exec` |

## Быстрый старт

```bash
cp -R msp3PaymentSkeleton ../msp3MyPay
cd ../msp3MyPay
php bin/init.php --name=msp3MyPay --provider=MyPay
```

Опциональные модули оставляете флагом `--keep`:

```bash
php bin/init.php --name=msp3MyPay --provider=MyPay --keep=second-method,bindings,receipts-extra
```

`--no-encrypt` ставит `encrypt => false` в `_build/config.inc.php`. `--self-destruct` удаляет `bin/init.php` после успеха. `--skip-tests` не запускает тесты после генерации.

После `init.php` в README и лексиконах не должно остаться имени скелета.

## Настройка после установки

1. Секрет положите в `msPayment.properties`: `secret`, `secret_key` или `webhook_secret`. Системные настройки это запасной вариант, если properties пусты.
2. Webhook ядра, если кабинет шлёт JSON на URL способа:

```
https://САЙТ/assets/components/minishop3/api.php?route=/api/v1/payment/webhook/{ID_СПОСОБА}
```

Пакетный `assets/components/msp3paymentskeleton/webhook.php` нужен, когда кабинет принимает один URL на магазин или шлёт form POST. JSON и `application/x-www-form-urlencoded` он разбирает; multipart нужен свой обработчик.

3. Тестовый режим по умолчанию включён. В тестовом режиме API использует только `test_secret_key`/`test_secret` (свойство `test_secret` создаёт resolver): боевой секрет на тестовый хост не отправляется.

`verifyWebhook` проверяет сырое тело. Заглушка `return true` в готовом пакете недопустима. В payload попытки не кладите `secret`, `token`, `api_key`, `password`.

Повтор того же `providerEventId` не должен ломать заказ.

## Настройки скелета

Ключ в MODX: `msp3paymentskeleton_<имя>`. После `init.php` префикс сменится на ваш пакет.

Ключи, которые читает `Settings` (`login`, `test_mode`, `currency`, чек, VAT, признак расчёта и предмет расчёта доставки), можно задать в `msPayment.properties`: свойство важнее системной настройки. `success_url`, `fail_url` и `debug` читаются только из системных настроек. Секреты (`secret`, `secret_key`, `webhook_secret`) ищутся в properties в первую очередь.

| Ключ | Тип | По умолчанию | Назначение |
|---|---|---|---|
| `msp3paymentskeleton_login` | text | пусто | Логин кабинета (замените) |
| `msp3paymentskeleton_secret_key` | password | пусто | Боевой секрет |
| `msp3paymentskeleton_test_secret_key` | password | пусто | Тестовый секрет |
| `msp3paymentskeleton_test_mode` | bool | да | Тестовый хост |
| `msp3paymentskeleton_payment_receipt` | bool | нет | Чек 54-ФЗ |
| `msp3paymentskeleton_vat_type` | list | `none` | НДС |
| `msp3paymentskeleton_payment_method` | list | `full_payment` | Признак расчёта |
| `msp3paymentskeleton_payment_object_delivery` | number | `4` | Предмет расчёта доставки |
| `msp3paymentskeleton_success_url` | text | пусто | Возврат после оплаты |
| `msp3paymentskeleton_fail_url` | text | пусто | Возврат после ошибки |
| `msp3paymentskeleton_debug` | bool | нет | Подробный лог |

## Сборка

```bash
cd core/components/msp3paymentskeleton && composer install && composer test
ENCRYPT=0 php _build/build.php
```

`encrypt => true` требует регистрацию пакета в [modstore.pro](https://modstore.pro/info/api).

`EncryptedVehicle` + `resolve.encryption.php`. Локально `ENCRYPT=0`. Резолверы покрывают install / upgrade / uninstall. `msPayment.properties` создаётся с пустыми ключами секрета.
