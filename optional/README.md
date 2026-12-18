# Опциональные модули

Подключаются флагом `--keep` при `init.php`. Каталог `optional/` не входит в транспорт; после генерации его можно удалить вручную.

| Модуль | Флаг | Что добавляет |
|---|---|---|
| [bindings](bindings/README.md) | `--keep=bindings` | Модель, сервис и сниппеты привязок карт/счетов для рекуррентных списаний |
| [receipts-extra](receipts-extra/README.md) | `--keep=receipts-extra` | Процессоры менеджера для списка чеков, полного расчёта и коррекции |
| [second-method](second-method/README.md) | `--keep=second-method` | Второй класс оплаты и запись в resolver `msPayment` |

Пример:

```bash
php bin/init.php --name=msp3MyPay --provider=MyPay --keep=second-method,bindings,receipts-extra
```
