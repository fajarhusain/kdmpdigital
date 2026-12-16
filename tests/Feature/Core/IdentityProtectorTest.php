<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Services\IdentityProtector;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/**
 * Semua nomor di tes ini FIKTIF dan tidak mewakili orang sungguhan.
 */
class IdentityProtectorTest extends TestCase
{
    private const FAKE_NIK = '9999010101000001';

    protected function setUp(): void
    {
        parent::setUp();
        config(['kdmp.identity.hmac_key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function protector(): IdentityProtector
    {
        return app(IdentityProtector::class);
    }

    public function test_blind_index_is_deterministic_and_normalized(): void
    {
        $a = $this->protector()->blindIndex('nik', self::FAKE_NIK);
        $b = $this->protector()->blindIndex('nik', '9999 0101.0100-0001');

        $this->assertSame($a, $b);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $a);
        $this->assertStringNotContainsString(self::FAKE_NIK, $a);
    }

    public function test_nik_and_kk_with_same_digits_have_different_indexes(): void
    {
        $this->assertNotSame(
            $this->protector()->blindIndex('nik', self::FAKE_NIK),
            $this->protector()->blindIndex('kk', self::FAKE_NIK),
        );
    }

    public function test_different_key_gives_different_index(): void
    {
        $first = $this->protector()->blindIndex('nik', self::FAKE_NIK);

        $this->app->forgetInstance(IdentityProtector::class);
        config(['kdmp.identity.hmac_key' => 'base64:'.base64_encode(str_repeat('z', 32))]);

        $this->assertNotSame($first, app(IdentityProtector::class)->blindIndex('nik', self::FAKE_NIK));
    }

    public function test_encryption_round_trip_does_not_store_plaintext(): void
    {
        $cipher = $this->protector()->encrypt('nik', self::FAKE_NIK);

        $this->assertStringNotContainsString(self::FAKE_NIK, $cipher);
        $this->assertSame(self::FAKE_NIK, $this->protector()->decrypt($cipher));
    }

    public function test_invalid_identity_is_rejected(): void
    {
        $this->assertFalse($this->protector()->isValid('nik', '12345'));
        $this->assertFalse($this->protector()->isValid('nik', 'ABCD010101000001'));

        $this->expectException(InvalidArgumentException::class);
        $this->protector()->blindIndex('nik', '12345');
    }

    public function test_unknown_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->protector()->blindIndex('paspor', self::FAKE_NIK);
    }

    public function test_mask_hides_middle_digits(): void
    {
        $this->assertSame('9999********0001', $this->protector()->mask(self::FAKE_NIK));
        $this->assertSame('****', $this->protector()->mask('1234'));
        $this->assertSame('', $this->protector()->mask(''));
    }

    public function test_missing_key_fails_loudly(): void
    {
        $this->app->forgetInstance(IdentityProtector::class);
        config(['kdmp.identity.hmac_key' => null]);

        $this->expectException(RuntimeException::class);
        app(IdentityProtector::class)->blindIndex('nik', self::FAKE_NIK);
    }

    public function test_short_key_is_rejected(): void
    {
        $this->app->forgetInstance(IdentityProtector::class);
        config(['kdmp.identity.hmac_key' => 'pendek']);

        $this->expectException(RuntimeException::class);
        app(IdentityProtector::class)->blindIndex('nik', self::FAKE_NIK);
    }
}
