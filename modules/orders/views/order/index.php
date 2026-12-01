<?php

use orders\services\OrderSearch;
use yii\data\ActiveDataProvider;
use yii\web\View;

/** @var View $this */
/** @var OrderSearch $filter */
/** @var string $indexUrl */
/** @var ActiveDataProvider $dataProvider */
/** @var array $servicesById */
/** @var array $statusTabs */
/** @var array $serviceDropdown */
/** @var array $modeDropdown */
/** @var array{filter: OrderSearch, searchUrl: string, searchTypes: array<int, string>, selectedSearchType: int} $searchForm */
/** @var string $exportUrl */

$this->params['ordersIndexUrl'] = $indexUrl;
if ($filter->hasErrors()) {
    echo $this->render('_errors', ['filter' => $filter, 'indexUrl' => $indexUrl]);
    return;
}

$this->title = Yii::t('orders', 'Orders');
?>

<?= $this->render('_statuses_tabs', [
    'statusTabs' => $statusTabs,
    'searchForm' => $searchForm,
    'exportUrl' => $exportUrl,
]) ?>
<?= $this->render('_grid', [
    'dataProvider' => $dataProvider,
    'servicesById' => $servicesById,
    'serviceDropdown' => $serviceDropdown,
    'modeDropdown' => $modeDropdown,
]) ?>
