# Backend — Laravel API кабинета покупателя

Описание проекта, API и модели статусов — в [README в корне репозитория](../README.md).

Основные места в коде:

- `app/Enums` — статусы обработки, оплаты, позиций и демо-сценарии с текстами для покупателя
- `app/Services/OrderStatusPresenter.php` — этапы, требуемое действие покупателя, следующий шаг, сводка сумм
- `app/Services/DemoScenarioApplier.php` — демо-состояния (только в памяти, без записи в БД)
- `app/Http/Controllers/Api/OrderController.php`, `routes/api.php` — API
- `database/seeders/TrainingOrderSeeder.php` + `database/data/` — учебная заявка и PDF-счёт
- `tests/Feature/OrderApiTest.php` — тесты API
