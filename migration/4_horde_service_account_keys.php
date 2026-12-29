<?php

/**
 * Add service target/account dimensions to external service credentials.
 */
class HordeServiceAccountKeys extends Horde_Db_Migration_Base
{
    public function up()
    {
        if (in_array('horde_token_grants', $this->tables())) {
            $this->addColumn('horde_token_grants', 'target_key', 'string', ['limit' => 255, 'null' => true]);
            $this->addColumn('horde_token_grants', 'account_id', 'string', ['limit' => 255, 'null' => true]);
            $this->addIndex('horde_token_grants', ['user_uid', 'provider_id', 'target_key', 'account_id', 'is_shared']);
        }

        if (in_array('horde_service_authorizations', $this->tables())) {
            $this->addColumn('horde_service_authorizations', 'target_key', 'string', ['limit' => 255, 'null' => true]);
            $this->addColumn('horde_service_authorizations', 'account_id', 'string', ['limit' => 255, 'null' => true]);
            $this->removePrimaryKey('horde_service_authorizations');
            $this->addIndex(
                'horde_service_authorizations',
                ['user_uid', 'provider_id', 'purpose_id', 'target_key', 'account_id'],
                ['unique' => true]
            );
        }

        if (in_array('horde_password_credentials', $this->tables())) {
            $this->addColumn('horde_password_credentials', 'target_key', 'string', ['limit' => 255, 'null' => true]);
            $this->addColumn('horde_password_credentials', 'account_id', 'string', ['limit' => 255, 'null' => true]);
            $this->removeIndex(
                'horde_password_credentials',
                ['column' => ['user_uid', 'provider_id', 'purpose_id']]
            );
            $this->addIndex(
                'horde_password_credentials',
                ['user_uid', 'provider_id', 'purpose_id', 'target_key', 'account_id'],
                ['unique' => true]
            );
        }
    }

    public function down()
    {
        if (in_array('horde_service_authorizations', $this->tables())) {
            $this->removeIndex(
                'horde_service_authorizations',
                ['column' => ['user_uid', 'provider_id', 'purpose_id', 'target_key', 'account_id']]
            );
            $this->removePrimaryKey('horde_service_authorizations');
            $this->primaryKey('horde_service_authorizations', 'user_uid');
        }

        if (in_array('horde_password_credentials', $this->tables())) {
            $this->removeIndex(
                'horde_password_credentials',
                ['column' => ['user_uid', 'provider_id', 'purpose_id', 'target_key', 'account_id']]
            );
            $this->addIndex(
                'horde_password_credentials',
                ['user_uid', 'provider_id', 'purpose_id'],
                ['unique' => true]
            );
        }
    }
}
