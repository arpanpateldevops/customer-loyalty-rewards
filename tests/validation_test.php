<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/validation.php';

$tests = [
 ['valid name accepted', fn() => valid_name('Aarav Patel'), true],
 ['unicode name accepted', fn() => valid_name('જિગ્નેશ પટેલ'), true],
 ['name too short rejected', fn() => valid_name('A'), false],
 ['name with script markup rejected', fn() => valid_name('<script>'), false],
 ['valid email accepted', fn() => valid_email_address('person@example.com'), true],
 ['invalid email rejected', fn() => valid_email_address('not-an-email'), false],
 ['strong password accepted', fn() => valid_password_strength('StrongPass123'), true],
 ['short password rejected', fn() => valid_password_strength('Aa123'), false],
 ['password without uppercase rejected', fn() => valid_password_strength('strongpass123'), false],
 ['blank optional phone accepted', fn() => valid_phone_number(''), true],
 ['valid phone accepted', fn() => valid_phone_number('+91 98765 43210'), true],
 ['invalid phone rejected', fn() => valid_phone_number('phone-number'), false],
 ['valid code accepted', fn() => valid_product_code('DEMO-TEA-0001'), true],
 ['code with spaces rejected', fn() => valid_product_code('DEMO TEA 0001'), false],
 ['lowercase code accepted', fn() => valid_product_code('demo-tea-0001'), true],
 ['positive integer accepted', fn() => valid_positive_integer('25', 100), true],
 ['zero rejected', fn() => valid_positive_integer('0', 100), false],
 ['integer over maximum rejected', fn() => valid_positive_integer('101', 100), false],
];
$failed = 0;
foreach ($tests as [$name, $test, $expected]) {
    $actual = (bool)$test(); $ok = $actual === $expected;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    if (!$ok) $failed++;
}
echo sprintf("\n%d tests, %d failures\n", count($tests), $failed);
exit($failed === 0 ? 0 : 1);
