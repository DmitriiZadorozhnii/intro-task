<?php

use orders\services\OrderSearch;
use yii\helpers\Html;
use yii\web\View;

/** @var View $this */
/** @var array $statusTabs */
/** @var array{filter: OrderSearch, searchUrl: string, searchTypes: array<int, string>, selectedSearchType: int} $searchForm */
/** @var string $exportUrl */
?>

<ul class="nav nav-tabs p-b">
    <?php foreach ($statusTabs as $tab): ?>
        <li<?= $tab['active'] ? ' class="active"' : '' ?>>
            <?= Html::a(Html::encode($tab['label']), $tab['url']) ?>
        </li>
    <?php endforeach ?>

    <li class="pull-right custom-search">
        <?= $this->render('_search', $searchForm) ?>
    </li>
    <li class="pull-right export-li">
        <a class="export" href="<?= Html::encode($exportUrl) ?>">
            <span class="glyphicon glyphicon-download-alt" aria-hidden="true"></span>
            <?= Html::encode(Yii::t('orders', 'Save result')) ?>
        </a>
    </li>
</ul>
