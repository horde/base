<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use DOMElement;
use Horde\Core\Config\Legacy\LegacyXmlSchemaImporter;
use Horde\PhpConfigFile\Schema\DriverRepository;
use Horde\PhpConfigFile\Schema\PropertyMetadata;
use RuntimeException;

/** Maps special conf.xml elements onto HordeDriverFields. */
final class HordeLegacyXmlSpecialFieldResolver
{
    private readonly HordeDriverFields $fields;

    public function __construct(
        DriverRepository $repository,
        private readonly LegacyXmlSchemaImporter $importer,
    ) {
        $this->fields = new HordeDriverFields($repository);
    }

    public function __invoke(DOMElement $node): PropertyMetadata
    {
        if ($node->tagName === 'configldapuser') {
            return $this->fields->ldapUser();
        }
        $name = $node->getAttribute('switchname');
        if ($name === '') {
            throw new RuntimeException("Special XML element <{$node->tagName}> is missing switchname.");
        }
        $baseconfig = $node->getAttribute('baseconfig') === 'true';
        $default = $node->getAttribute('default');

        return match ($node->tagName) {
            'configsql' => $this->fields->sql($name, $this->extra($node), $baseconfig, $default),
            'confignosql' => $this->fields->noSql($name, $this->extra($node), $baseconfig, $default),
            'configldap' => $this->fields->ldap(
                $name,
                $this->extra($node),
                $baseconfig,
                $default,
                $baseconfig && $this->booleanDefault($node),
                array_values(array_filter(array_map('trim', explode(',', $node->getAttribute('excludebind'))))),
            ),
            'configvfs' => $this->fields->vfs($name, $this->cases($node), $baseconfig, $default),
            default => throw new RuntimeException("No Horde handler for <{$node->tagName}>."),
        };
    }

    /** @return list<PropertyMetadata> */
    private function extra(DOMElement $node): array
    {
        return $this->importer->importFields($node, $this);
    }

    /** @return array<string, list<PropertyMetadata>> */
    private function cases(DOMElement $node): array
    {
        $cases = [];
        foreach ($node->childNodes as $case) {
            if ($case instanceof DOMElement && $case->tagName === 'case') {
                $cases[$case->getAttribute('name')] = $this->extra($case);
            }
        }
        return $cases;
    }

    private function booleanDefault(DOMElement $node): bool
    {
        $value = strtolower(trim($node->textContent));
        return match ($value) {
            'true', '1', 'yes' => true,
            'false', '0', 'no', '' => false,
            default => throw new RuntimeException("Invalid boolean default '{$value}' for <{$node->tagName}>."),
        };
    }
}
