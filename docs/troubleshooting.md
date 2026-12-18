# Разбор сбоев

Назад: [README](../README.md). Смежные страницы: [настройка](setup.md), [вкладка менеджера](manager-tab.md).

## Payment is not configured

Пустые login/secret. Скелет сам в шлюз не ходит, пока не заполните `ApiClient`.

## Webhook 400 Invalid payload

Пакетный `webhook.php` принимает JSON и `application/x-www-form-urlencoded` и ждёт то, что вы разобрали в `WebhookParser`. Для multipart или другого формата нужен свой обработчик, не JSON-маршрут ядра.

## Процессоры без id провайдера

Ядро сохранило только `payment_link`. Образец уже вызывает `initiate()` в `send()`, если create вернул `operationId` / `invoice_id` / `mdOrder`. Допишите ключи провайдера в `persistCreateExtras()`.

## Возврат: дождитесь webhook

Попытка ещё `pending`. Сначала paid-событие или capture. Это правило MiniShop3, не дыра скелета.

## Тесты не проходят

```bash
cd core/components/msp3paymentskeleton
composer install
composer test
php -l <изменённый_файл>
```
