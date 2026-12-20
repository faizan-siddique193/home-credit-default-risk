<?php
final class IsolationProbeTest extends \PHPUnit\Framework\TestCase
{
    public function testIsolation(): void
    {
        self::fail('Intentional PHP isolation probe');
    }
}
