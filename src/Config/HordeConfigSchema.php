<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\PhpConfigFile\Schema\ConfigSchema;
use Horde\PhpConfigFile\Schema\ConfigSection;
use Horde\PhpConfigFile\Schema\DriverRepository;

final class HordeConfigSchema extends ConfigSchema
{
    public function __construct(DriverRepository $repository)
    {
        $drivers = new HordeDriverFields($repository);
        $plain = new HordeSections($drivers);
        $sections = [
            $plain->server(),
            $plain->urls(),
            $plain->adminApi(),
            $plain->session(),
            $plain->cookie(),
            $plain->sessionWhoami(),
            new ConfigSection('sql', 'Database', [$drivers->sql('phptype', baseconfig: true)]),
            new ConfigSection('nosql', 'Database', [$drivers->noSql('phptype', baseconfig: true, default: 'false')]),
            new ConfigSection('ldap', 'LDAP', [$drivers->ldap('useldap', baseconfig: true)]),
            $plain->auth(),
            $plain->signup(),
            $plain->log(),
            $plain->prefs(),
            $plain->alarms(),
            $plain->group(),
            $plain->perms(),
            $plain->share(),
            $plain->cache(),
            $plain->lock(),
            $plain->token(),
            $plain->history(),
            $plain->davstorage(),
            $plain->mailer(),
            new ConfigSection('vfs', 'Virtual File Storage', [$drivers->vfs('type', baseconfig: true, default: 'Sql')]),
            $plain->sessionhandler(),
            $plain->http(),
            $plain->spell(),
            $plain->gnupg(),
            $plain->openssl(),
            $plain->image(),
            $plain->exif(),
            $plain->mime(),
            $plain->geoip(),
            $plain->timezone(),
            $plain->problems(),
            $plain->menu(),
            $plain->portal(),
            $plain->fortune(),
            $plain->accounts(),
            $plain->user(),
            $plain->api(),
            $plain->facebook(),
            $plain->twitter(),
            $plain->weather(),
            $plain->maps(),
            $plain->imap(),
            $plain->hashtable(),
            $plain->activesync(),
            $plain->oauthServer(),
            $plain->oauthLogin(),
            $plain->passwordCredentials(),
            $plain->serviceCredentials(),
            $plain->serviceTypes(),
            $plain->oauthService(),
        ];

        parent::__construct(
            'horde',
            'Horde base application configuration',
            $sections,
            (new HordeRootFields())->fields(),
        );
    }
}
