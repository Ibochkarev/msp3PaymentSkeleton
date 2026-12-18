# Вкладка менеджера и чек

Назад: [README](../README.md). Смежные страницы: [интеграция с MiniShop3](ms3-integration.md), [настройка](setup.md).

## Вкладка заказа

Плагин вешает вкладку через `MS3OrderTabsRegistry`. Не занимайте ключи `info`, `products`, `address`, `history`, `ms3_shipment`. Handler берите через `PaymentService::loadPaymentHandler`.

Регистрация в `order-tab.js`: stub с `pendingTabs`, один `register()`, без `DOMContentLoaded` / `setTimeout`. Иначе после загрузки `order.min.js` ключ регистрируется дважды.

Скрипт из плагина грузится до `order.min.js`. Пока реестра нет, создайте stub с `pendingTabs` и один раз вызовите `register()` — как в [доках MS3](https://docs.modx.pro/en/components/minishop3/development/order-tabs-integration) и в `assets/.../js/mgr/order-tab.js`. Не повторяйте `register` через `DOMContentLoaded` и `setTimeout`: после монтирования Vue оба сработают и дадут `Tab with key "…" already registered`.

Конфиг (`connectorUrl`, лексикон) пишите в `addHtml` *перед* `<script src="…/order-tab.js">`. `addJavascript` в менеджере часто уходит в head раньше inline-конфига: вкладка замораживает пустой `cfg`, кнопки без подписей, ошибка `connectorUrl is not configured`.

Подпись webhook ищется (без учёта регистра) в заголовках `X-Signature`, `X-Webhook-Signature`, `Signature`, иначе в поле `signature` JSON-тела: `Signature::fromRequest()`.

Connector проверяет сессию mgr, токен `HTTP_MODAUTH` и права: чтение требует `msorder_view` или `msorder_list`, запись — `msorder_save`.

Возврат зовёт `lifecycle->refund()`, не `$order->set('status_id')`. На попытке `pending` или `authorized` вкладка не ходит в API и пишет, что сначала нужен webhook оплаты или capture.

`BaseProcessor::initialize()` сбрасывает общий `modError`. Иначе текст прошлого failure останется на следующем success.

## Чек 54-ФЗ

Чек не уходит без email покупателя. Если модуль receipts оставляли при `init.php`, правьте поля в событии пакета `msp3PaymentSkeletonOnPrepareReceiptItem` (см. [ms3-integration.md](ms3-integration.md)).
