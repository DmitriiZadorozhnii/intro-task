<?php

declare(strict_types=1);

use orders\assets\OrdersAsset;
use yii\helpers\Html;
use yii\web\View;

/** @var View $this */
/** @var string $content */

OrdersAsset::register($this);

$ordersIndexUrl = $this->params['ordersIndexUrl'];
?>
<?php $this->beginPage() ?>
    <!DOCTYPE html>
    <html lang="<?= Html::encode(Yii::$app->language) ?>">
    <head>
        <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= Html::encode($this->title ?: Yii::t('orders', 'Orders')) ?></title>
        <?php $this->head() ?>
    </head>
    <body>
    <?php $this->beginBody() ?>
    <nav class="navbar navbar-fixed-top navbar-default">
        <div class="container-fluid">
            <div class="navbar-header">
                <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#bs-navbar-collapse" aria-expanded="false">
                <span class="sr-only"><?= Html::encode(Yii::t('orders', 'Toggle navigation')) ?></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="bs-navbar-collapse">
                <ul class="nav navbar-nav">
                    <li class="active">
                        <a href="<?= Html::encode($ordersIndexUrl) ?>"><?= Html::encode(Yii::t('orders', 'Orders')) ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <?= $content ?>
    </div>

    <?php $this->endBody() ?>
    </body>
    </html>
<?php $this->endPage() ?>
