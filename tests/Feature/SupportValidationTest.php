<?php

namespace Tests\Feature;

use App\Support\NationalId;
use App\Support\Sheba;
use Tests\TestCase;

class SupportValidationTest extends TestCase
{
    public function test_national_id_check_digit_vectors(): void
    {
        $this->assertTrue(NationalId::isValid('0013542419'));
        $this->assertTrue(NationalId::isValid('0012345679'));
        $this->assertTrue(NationalId::isValid('۱۲۳۴۵۶۷۸۹۱'));
        $this->assertFalse(NationalId::isValid('1234567890'));
        $this->assertFalse(NationalId::isValid('1111111111'));
        $this->assertFalse(NationalId::isValid('123456789'));
        $this->assertSame('1234567891', NationalId::normalize(' ۱۲۳۴۵۶-۷۸۹۱ '));
    }

    public function test_sheba_mod97_validation(): void
    {
        $this->assertTrue(Sheba::isValid('IR820540102680020817909002'));
        $this->assertTrue(Sheba::isValid('ir82 0540 1026 8002 0817 9090 02'));
        $this->assertTrue(Sheba::isValid('820540102680020817909002'));
        $this->assertFalse(Sheba::isValid('IR120540102680020817909002'));
        $this->assertFalse(Sheba::isValid('IR82054010268002081790900'));
        $this->assertSame('IR820540102680020817909002', Sheba::normalize('ir82 0540 1026 8002 0817 9090 02'));
    }
}
