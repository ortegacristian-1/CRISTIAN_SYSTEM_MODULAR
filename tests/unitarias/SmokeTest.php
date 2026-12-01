<?php
use PHPUnit\Framework\TestCase;
final class SmokeTest extends TestCase
{
    public function testElEntornoDePruebasEstaActivo(): void
    {
        self::assertTrue(extension_loaded('pdo'));
        self::assertTrue(extension_loaded('pdo_mysql'));
    }
}
