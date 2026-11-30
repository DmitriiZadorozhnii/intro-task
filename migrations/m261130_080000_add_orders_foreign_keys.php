<?php

use yii\db\Migration;

class m261130_080000_add_orders_foreign_keys extends Migration
{
    public function safeUp(): void
    {
        $this->createIndex('idx-orders-user_id', 'orders', 'user_id');
        $this->createIndex('idx-orders-service_id', 'orders', 'service_id');

        $this->addForeignKey(
            'fk-orders-user_id',
            'orders',
            'user_id',
            'users',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-orders-service_id',
            'orders',
            'service_id',
            'services',
            'id',
            'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropForeignKey('fk-orders-service_id', 'orders');
        $this->dropForeignKey('fk-orders-user_id', 'orders');
        $this->dropIndex('idx-orders-service_id', 'orders');
        $this->dropIndex('idx-orders-user_id', 'orders');
    }
}
