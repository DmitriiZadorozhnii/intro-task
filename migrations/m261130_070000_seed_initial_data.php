<?php

use yii\db\Migration;

class m261130_070000_seed_initial_data extends Migration
{
    /**
     * @return void
     */
    public function safeUp(): void
    {
        $path = __DIR__ . '/test_db_data.sql';
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new \RuntimeException(
                'Cannot read SQL dump: ' . $path
            );
        }

        $this->db->createCommand($sql)->execute();
    }

    /**
     * @return void
     */
    public function safeDown(): void
    {
        $this->truncateTable('orders');
        $this->truncateTable('services');
        $this->truncateTable('users');
    }
}
