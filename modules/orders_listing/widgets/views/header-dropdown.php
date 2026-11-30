<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var string $id */
/** @var string $label */
/** @var array $items */
?>

<div class="dropdown">
    <button
        class="btn btn-th btn-default dropdown-toggle"
        type="button"
        id="<?= Html::encode($id) ?>"
        data-toggle="dropdown"
        aria-haspopup="true"
        aria-expanded="false"
    >
        <?= Html::encode($label) ?>
        <span class="caret"></span>
    </button>

    <ul
        class="dropdown-menu"
        aria-labelledby="<?= Html::encode($id) ?>"
    >
        <?php foreach ($items as $item): ?>
            <li class="<?= Html::encode($item['class']) ?>">
                <a
                    href="<?= Html::encode(Url::to($item['url'])) ?>"
                    <?php if ($item['disabled']): ?>
                        tabindex="-1"
                        aria-disabled="true"
                    <?php endif ?>
                >
                    <?php if ($item['prefix'] !== null): ?>
                        <span class="label-id">
                            <?= Html::encode($item['prefix']) ?>
                        </span>
                    <?php endif ?>

                    <?= Html::encode($item['label']) ?>
                </a>
            </li>
        <?php endforeach ?>
    </ul>
</div>
