<?php

use PHPUnit\Framework\TestCase;

class Php85CompatibilityTest extends TestCase
{
    public function testEscapingNullSafeHelper()
    {
        $this->assertSame('', e(null));
        $this->assertSame('&lt;b&gt;&amp;&quot;&lt;/b&gt;', e('<b>&"</b>'));
    }

    public function testFormattingHelpersHandleNullAndEmptyValues()
    {
        $this->assertSame('Rp 0', formatRupiah(null));
        $this->assertSame('Rp 0', formatRupiah(''));
        $this->assertSame('Rp 150.000', formatRupiah(150000));

        $this->assertSame('-', formatDate(null));
        $this->assertSame('-', formatDate('0000-00-00'));
        $this->assertSame('-', formatDate('invalid-date'));
        $this->assertSame('10-05-2026', formatDate('2026-05-10'));

        $this->assertSame('-', formatDatetime(null));
        $this->assertSame('-', formatDatetime('0000-00-00 00:00:00'));
        $this->assertSame('10-05-2026 14:30', formatDatetime('2026-05-10 14:30:00'));
    }

    public function testGenerateRandomStringHandlesOddAndMinimumLengths()
    {
        $odd = generateRandomString(7);
        $this->assertSame(7, strlen($odd));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{7}$/', $odd);

        $min = generateRandomString(0);
        $this->assertSame(1, strlen($min));
    }

    public function testSanitizeHandlesNullAndNestedArrays()
    {
        $this->assertSame('', sanitize(null));

        $sanitized = sanitize([
            'empty' => null,
            'xss' => '<script>alert("1")</script>Test',
        ]);

        $this->assertSame('', $sanitized['empty']);
        $this->assertSame('alert(&quot;1&quot;)Test', $sanitized['xss']);
    }

    public function testDatabaseSingletonUsesUnserializeInsteadOfWakeup()
    {
        $reflection = new ReflectionClass(Database::class);
        $this->assertFalse($reflection->hasMethod('__wakeup'));
        $this->assertTrue($reflection->hasMethod('__unserialize'));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Cannot unserialize singleton');

        $instance = Database::getInstance();
        $instance->__unserialize([]);
    }

    public function testDatabaseConfigUsesPhp85MysqlConstant()
    {
        $options = config('db.options');
        $this->assertIsArray($options);

        $initKey = defined('Pdo\Mysql::ATTR_INIT_COMMAND')
            ? Pdo\Mysql::ATTR_INIT_COMMAND
            : 1002;

        $this->assertArrayHasKey($initKey, $options);
        $this->assertSame('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci', $options[$initKey]);
    }

    public function testBackupDeleteRouteRequiresPost()
    {
        $routesSource = file_get_contents(ROOT_PATH . '/app/routes.php');
        $this->assertIsString($routesSource);
        $this->assertStringContainsString("->post('/settings/backup/delete', 'Settings@deleteBackup')", $routesSource);
        $this->assertStringNotContainsString("->get('/settings/backup/delete'", $routesSource);
    }
}
