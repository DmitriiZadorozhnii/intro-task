<?php

namespace orders;

use Yii;
use yii\i18n\PhpMessageSource;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'orders\controllers';
    public $layout = '@app/modules/orders/views/layouts/main';

    public function init()
    {
        parent::init();
        $this->registerTranslations();
    }

    private function registerTranslations(): void
    {
        if (!isset(Yii::$app->i18n->translations['orders'])) {
            Yii::$app->i18n->translations['orders'] = [
                'class' => PhpMessageSource::class,
                'basePath' => '@app/modules/orders/messages',
                'sourceLanguage' => 'en',
            ];
        }
    }
}
