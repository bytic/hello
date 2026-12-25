<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Migration\IrreversibleMigrationException;

final class ExternalOauthAuthorizations extends AbstractMigration
{
    public function up(): void
    {
        $clients = $this->table('oauth_clients');
        $clients->changeColumn('grant_types', 'string', ['limit' => 255, 'null' => false]);
        if (!$clients->hasColumn('is_confidential')) {
            $clients->addColumn('is_confidential', 'boolean', ['default' => true, 'null' => false]);
        }
        $clients->update();

        $refresh = $this->table('oauth_refresh_tokens');
        if (!$refresh->hasColumn('revoked')) {
            $refresh->addColumn('revoked', 'boolean', ['default' => false, 'null' => false])->update();
        }

        if (!$this->hasTable('oauth_authorizations')) {
            $this->table('oauth_authorizations', ['signed' => true])
                ->addColumn('identifier', 'string', ['limit' => 64])
                ->addColumn('client_id', 'integer')
                ->addColumn('user_id', 'string', ['limit' => 100])
                ->addColumn('resource', 'text')
                ->addColumn('scopes', 'text')
                ->addColumn('context', 'json')
                ->addColumn('created_at', 'datetime')
                ->addColumn('revoked_at', 'datetime', ['null' => true])
                ->addIndex(['identifier'], ['unique' => true])
                ->addIndex(['user_id', 'revoked_at'])
                ->addForeignKey('client_id', 'oauth_clients', 'id')
                ->create();
        }
        foreach (['oauth_auth_codes', 'oauth_access_tokens'] as $name) {
            $table = $this->table($name);
            if ($name === 'oauth_access_tokens') {
                $table->changeColumn('client_id', 'string', ['limit' => 255, 'null' => false]);
            } else {
                $table->changeColumn('redirect_uri', 'text', ['null' => true]);
            }
            if (!$table->hasColumn('authorization_id')) {
                $table->addColumn('authorization_id', 'integer', ['null' => true])
                    ->addForeignKey('authorization_id', 'oauth_authorizations', 'id');
            }
            if (!$table->hasColumn('token_digest') && $name === 'oauth_access_tokens') {
                $table->addColumn('token_digest', 'string', ['limit' => 64, 'null' => true])
                    ->addColumn('refresh_digest', 'string', ['limit' => 64, 'null' => true])
                    ->addIndex('token_digest')->addIndex('refresh_digest');
            }
            $table->update();
        }
    }

    public function down(): void
    {
        throw new IrreversibleMigrationException('Downgrade the application with external OAuth disabled. Keep grant history.');
    }
}
