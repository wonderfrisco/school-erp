<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Alpine treats :disabled="undefined" as disabled, so a button bound to a
 * lookup such as busy[id] (undefined until first used) can never be clicked.
 * Such bindings must be coerced to a boolean: :disabled="!!busy[id]".
 */
class AlpineDisabledBindingTest extends TestCase
{
    public function test_disabled_bindings_on_lookups_are_coerced_to_booleans(): void
    {
        $bad = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $f) {
            if (! str_ends_with($f->getFilename(), '.blade.php')) {
                continue;
            }
            foreach (file($f->getPathname()) as $n => $line) {
                if (preg_match('/:disabled="[A-Za-z_]\w*\[[^"]*\]"/', $line)) {
                    $bad[] = str_replace(resource_path('views'), '', $f->getPathname()).':'.($n + 1);
                }
            }
        }
        $this->assertSame([], $bad, 'Use :disabled="!!lookup[key]" in: '.implode(', ', $bad));
    }
}
