<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\PhpConfigFile\Schema\OptionProvider;
use Horde_Registry;
use Horde_Exception;

final class HordeConfigOptionProvider implements OptionProvider
{
    public function __construct(private readonly Horde_Registry $registry) {}

    public function getOptions(string $source): ?array
    {
        $parts = explode(':', $source, 3);
        if (count($parts) !== 3 || $parts[0] !== 'configspecial') {
            return null;
        }

        [, $app, $name] = $parts;
        try {
            $options = $this->registry->callAppMethod(
                $app,
                'configSpecialValues',
                ['args' => [$name], 'noperms' => true],
            );
        } catch (Horde_Exception) {
            return null;
        }

        return is_array($options) ? $options : null;
    }
}
