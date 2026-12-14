<?php

namespace Tests\Unit;

use App\Models\Admin\Seragam\StokBarang;
use App\Support\SqidCodec;
use App\Support\Sqids\PurePhpMath;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HasSqidTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SqidCodec::reset();
    }

    public function test_pure_php_math_handles_arbitrary_integer_operations_accurately(): void
    {
        $math = new PurePhpMath;

        $this->assertSame('100000000000000000000', $math->add('99999999999999999999', '1'));
        $this->assertSame('56088', $math->multiply('123', '456'));
        $this->assertSame('0', $math->multiply('999', '0'));
        $this->assertSame('12345', $math->divide('765390', '62'));
        $this->assertSame('0', $math->mod('765390', '62'));
        $this->assertSame('4', $math->mod('1000000000000', '62'));
        $this->assertTrue($math->greaterThan('1000', '999'));
        $this->assertFalse($math->greaterThan('999', '1000'));
        $this->assertSame(42, $math->intval('42'));
        $this->assertSame('42', $math->strval('00042'));
        $this->assertSame('42', $math->get(42));
    }

    public function test_sqid_codec_encodes_and_decodes_canonically(): void
    {
        $encoded = SqidCodec::encode(42);

        $this->assertGreaterThanOrEqual(8, strlen($encoded));
        $this->assertSame(42, SqidCodec::decode($encoded));
        $this->assertSame(PHP_INT_MAX, SqidCodec::decode(SqidCodec::encode(PHP_INT_MAX)));

        $this->assertNull(SqidCodec::decode(''));
        $this->assertNull(SqidCodec::decode(null));
        $this->assertNull(SqidCodec::decode(123));
        $this->assertNull(SqidCodec::decode('invalid!@#'));
        $this->assertNull(SqidCodec::decode($encoded.'extra'));
    }

    public function test_stok_barang_model_uses_sqid_as_route_key_and_rejects_invalid_sqids_with_404(): void
    {
        $stokBarang = new StokBarang;
        $stokBarang->id = 15;

        $expectedSqid = SqidCodec::encode(15);

        $this->assertSame($expectedSqid, $stokBarang->getRouteKey());
        $this->assertSame($expectedSqid, $stokBarang->sqid);
        $this->assertStringContainsString($expectedSqid, route('admin.seragam.stok-barang.edit', $stokBarang));
        $this->assertStringNotContainsString('/15/', route('admin.seragam.stok-barang.edit', $stokBarang));

        $this->expectException(HttpException::class);

        try {
            $stokBarang->resolveRouteBinding('not-a-valid-sqid-!');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_soft_deletable_route_binding_also_aborts_404_for_invalid_sqid(): void
    {
        $stokBarang = new StokBarang;

        $this->expectException(HttpException::class);

        try {
            $stokBarang->resolveSoftDeletableRouteBinding('0');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_prevent_lazy_loading_is_enabled_outside_production(): void
    {
        $this->assertFalse(app()->isProduction());
        $this->assertTrue(Model::preventsLazyLoading());
    }
}
