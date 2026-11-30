1. Создать .env и скопировать туда .env.expample
2. Запустить контейнеры
```
docker compose up -d --build
```
3. Зайти в yii-app контейнер и выполнить
```
composer install
composer dump-autoload
```
4. Подготовка бд
```
docker compose exec yii-app php yii migrate --interactive=0
```
5. Открыть http://localhost:8080/orders
