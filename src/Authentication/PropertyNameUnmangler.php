<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use SensitiveParameter;

use function array_combine;
use function array_intersect_key;
use function array_keys;
use function is_string;
use function strrpos;
use function substr;

/**
 * Read a serialized payload by bare property names, whichever way it was written.
 *
 * AccessToken, TokenAuthentication and ClientCredentialAuthentication define
 * __serialize() and write their fields under bare names. In 1.6.1 they had no such
 * method, so PHP keyed each private property by its mangled name instead. Their
 * __unserialize() reads both through here, so a token cached by 1.6.1 still restores
 * after an upgrade.
 *
 * @internal Only the SDK's authentication classes call this, from __unserialize()
 */
final class PropertyNameUnmangler
{
    /**
     * Key a serialized payload by bare property names.
     *
     * PHP's default serialization keys a private property as NUL, the class name, NUL and
     * the property name, and a protected one as NUL, an asterisk, NUL and the name.
     * Everything up to the last NUL is removed, and a key without one is kept as it is. An
     * integer key is dropped, since no property has one. The payload is a sensitive
     * parameter, so a stack trace through here never shows the credential it carries.
     *
     * @param  array<mixed>         $data The payload unserialize() passed to __unserialize()
     *                                    (for example `["\0OpenFGA\Authentication\AccessToken\0token" => '…']`)
     * @return array<string, mixed> The same values keyed by property name (for example `['token' => '…']`)
     */
    public static function unmangle(#[SensitiveParameter] array $data): array
    {
        $names = [];

        foreach (array_keys($data) as $key) {
            if (is_string($key)) {
                $prefixEnd = strrpos($key, "\0");
                $names[$key] = false === $prefixEnd ? $key : substr($key, $prefixEnd + 1);
            }
        }

        return array_combine($names, array_intersect_key($data, $names));
    }
}
