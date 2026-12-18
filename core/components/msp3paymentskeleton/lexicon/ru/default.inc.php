<?php

$_lang['msp3paymentskeleton.tab_title'] = 'Payment Skeleton';
$_lang['msp3paymentskeleton.tab_attempts'] = 'Платёжные попытки';
$_lang['msp3paymentskeleton.tab_empty'] = 'По этому заказу ещё нет попыток Payment Skeleton.';
$_lang['msp3paymentskeleton.action_refund'] = 'Возврат';
$_lang['msp3paymentskeleton.action_cancel'] = 'Отменить платёж';
$_lang['msp3paymentskeleton.action_sync'] = 'Синхронизировать';
$_lang['msp3paymentskeleton.field_amount'] = 'Сумма возврата';
$_lang['msp3paymentskeleton.field_reason'] = 'Причина';
$_lang['msp3paymentskeleton.confirm_refund'] = 'Отправить запрос на возврат?';
$_lang['msp3paymentskeleton.confirm_cancel'] = 'Отменить платёж у провайдера?';
$_lang['msp3paymentskeleton.err_order'] = 'Укажите ID заказа';
$_lang['msp3paymentskeleton.err_order_not_found'] = 'Заказ не найден';
$_lang['msp3paymentskeleton.err_attempt'] = 'Платёжная попытка не найдена';
$_lang['msp3paymentskeleton.err_payment_id'] = 'Нет идентификатора платежа';
$_lang['msp3paymentskeleton.err_lifecycle'] = 'Провайдер принял запрос, но MiniShop3 не обновил попытку.';
$_lang['msp3paymentskeleton.err_refund_pending'] = 'Сначала дождитесь webhook оплаты или спишите холд. Возврат только после статуса paid.';
$_lang['msp3paymentskeleton.err_refund_hold'] = 'Сначала спишите холд. Возврат после capture.';
$_lang['msp3paymentskeleton.err_refund_done'] = 'Попытка уже возвращена.';
$_lang['msp3paymentskeleton.err_refund_status'] = 'Возврат недоступен в текущем статусе попытки.';
$_lang['msp3paymentskeleton.err_refund_amount'] = 'Сумма возврата больше остатка по попытке.';
$_lang['msp3paymentskeleton.err_refund_id'] = 'Провайдер выполнил возврат, но не вернул id возврата. Проверьте кабинет провайдера.';
$_lang['msp3paymentskeleton.err_cancel_status'] = 'Отмена доступна только для попыток в статусе pending или authorized.';
$_lang['msp3paymentskeleton.err_not_configured'] = 'Платёжный пакет не настроен: укажите login и secret_key в properties способа или в системных настройках.';
$_lang['msp3paymentskeleton.tab_loading'] = 'Загрузка…';
$_lang['msp3paymentskeleton.err_connector'] = 'Не удалось загрузить настройки вкладки. Обновите страницу.';
$_lang['msp3paymentskeleton.err_generic'] = 'Запрос не выполнен. Проверьте журнал ошибок.';
