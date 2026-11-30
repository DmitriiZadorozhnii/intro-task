<?php

use orders\models\OrderFilter;
use orders\dto\OrdersIndexResultDTO;
use yii\web\View;

/** @var View $this */
/** @var OrdersIndexResultDTO $result */
/** @var array $statusTabs */
/** @var array $serviceDropdown */
/** @var array $modeDropdown */
/** @var array{filter: OrderFilter, searchUrl: string, searchTypes: array<int, string>, selectedSearchType: int} $searchForm */
/** @var string $exportUrl */

$this->title = Yii::t('orders', 'Orders');
?>

<?= $this->render('_statuses_tabs', [
    'statusTabs' => $statusTabs,
    'searchForm' => $searchForm,
    'exportUrl' => $exportUrl,
]) ?>
<?= $this->render('_grid', [
    'result' => $result,
    'serviceDropdown' => $serviceDropdown,
    'modeDropdown' => $modeDropdown,
]) ?>
