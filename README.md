1. Запустить контейнеры
```
docker compose up -d --build
```
2. Подготовка бд
```
docker compose exec yii-app php yii migrate --interactive=0
```
