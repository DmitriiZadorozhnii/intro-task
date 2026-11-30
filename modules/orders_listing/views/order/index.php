<?php

use app\modules\orders_listing\dto\OrdersIndexResultDTO;
use app\modules\orders_listing\services\OrderService;
use yii\helpers\Html;
use yii\web\View;

/** @var View $this */
/** @var OrderService $filter */
/** @var OrdersIndexResultDTO|null $result */
/** @var array $statusTabs */
/** @var array $modeItems */

$this->title = Yii::t('orders', 'Orders');
?>

<?php if ($result === null): ?>
    <?= $this->render('_errors', [
        'filter' => $filter,
    ]) ?>
    <p>
        <?= Html::a(Html::encode(Yii::t('orders', 'All orders')), ['/orders_listing/order/index']) ?>
    </p>
<?php else: ?>
    <?= $this->render('_statuses_tabs', [
        'filter' => $filter,
        'statusTabs' => $statusTabs,
    ]) ?>

    <?= $this->render('_grid', [
        'filter' => $filter,
        'result' => $result,
        'modeItems' => $modeItems,
    ]) ?>
<?php endif ?>
