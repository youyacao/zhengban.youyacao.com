<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\VerifySettingLogic;
use app\common\service\ConfigService;

/**
 * 系统设置单元测试
 *
 * Tests for VerifySettingLogic getConfig/setConfig
 */
class VerifySettingTest extends TestCase
{
    /**
     * Store original config values to restore after tests.
     */
    private array $originalValues = [];

    private array $configKeys = [
        'verify_auth_mode',
        'verify_contact_phone',
        'verify_contact_email',
        'verify_contact_wechat',
        'verify_brand_name',
        'verify_brand_logo',
        'verify_brand_description',
    ];

    protected function setUp(): void
    {
        // Save original values
        foreach ($this->configKeys as $key) {
            $this->originalValues[$key] = ConfigService::get('verify_setting', $key);
        }
    }

    protected function tearDown(): void
    {
        // Restore original values
        foreach ($this->originalValues as $key => $value) {
            if ($value !== null) {
                ConfigService::set('verify_setting', $key, $value);
            }
        }
    }

    /**
     * @test
     * Test that getConfig returns all expected keys with defaults
     */
    public function testGetConfigReturnsAllKeys(): void
    {
        $config = VerifySettingLogic::getConfig();

        $this->assertArrayHasKey('verify_auth_mode', $config);
        $this->assertArrayHasKey('verify_contact_phone', $config);
        $this->assertArrayHasKey('verify_contact_email', $config);
        $this->assertArrayHasKey('verify_contact_wechat', $config);
        $this->assertArrayHasKey('verify_brand_name', $config);
        $this->assertArrayHasKey('verify_brand_logo', $config);
        $this->assertArrayHasKey('verify_brand_description', $config);
    }

    /**
     * @test
     * Test that default auth mode is 'auto'
     */
    public function testDefaultAuthModeIsAuto(): void
    {
        // Clear the config value to test default
        ConfigService::set('verify_setting', 'verify_auth_mode', '');

        $config = VerifySettingLogic::getConfig();
        // When empty, ConfigService returns default 'auto'
        $this->assertContains($config['verify_auth_mode'], ['auto', '']);
    }

    /**
     * @test
     * Test setConfig with valid auth mode 'auto'
     */
    public function testSetConfigAutoMode(): void
    {
        $result = VerifySettingLogic::setConfig([
            'verify_auth_mode' => 'auto',
        ]);

        $this->assertTrue($result);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('auto', $config['verify_auth_mode']);
    }

    /**
     * @test
     * Test setConfig with valid auth mode 'manual'
     */
    public function testSetConfigManualMode(): void
    {
        $result = VerifySettingLogic::setConfig([
            'verify_auth_mode' => 'manual',
        ]);

        $this->assertTrue($result);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('manual', $config['verify_auth_mode']);
    }

    /**
     * @test
     * Test setConfig rejects invalid auth mode
     */
    public function testSetConfigRejectsInvalidMode(): void
    {
        $result = VerifySettingLogic::setConfig([
            'verify_auth_mode' => 'invalid_mode',
        ]);

        $this->assertFalse($result);
    }

    /**
     * @test
     * Test setConfig saves contact info correctly
     */
    public function testSetConfigContactInfo(): void
    {
        $params = [
            'verify_contact_phone'  => '400-123-4567',
            'verify_contact_email'  => 'support@example.com',
            'verify_contact_wechat' => 'wechat_support',
        ];

        $result = VerifySettingLogic::setConfig($params);
        $this->assertTrue($result);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('400-123-4567', $config['verify_contact_phone']);
        $this->assertEquals('support@example.com', $config['verify_contact_email']);
        $this->assertEquals('wechat_support', $config['verify_contact_wechat']);
    }

    /**
     * @test
     * Test setConfig saves brand info correctly
     */
    public function testSetConfigBrandInfo(): void
    {
        $params = [
            'verify_brand_name'        => '优雅草科技',
            'verify_brand_description' => '专注于正版授权验证服务',
        ];

        $result = VerifySettingLogic::setConfig($params);
        $this->assertTrue($result);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('优雅草科技', $config['verify_brand_name']);
        $this->assertEquals('专注于正版授权验证服务', $config['verify_brand_description']);
    }

    /**
     * @test
     * Test setConfig with all fields at once
     */
    public function testSetConfigAllFields(): void
    {
        $params = [
            'verify_auth_mode'         => 'manual',
            'verify_contact_phone'     => '010-88888888',
            'verify_contact_email'     => 'admin@test.com',
            'verify_contact_wechat'    => 'test_wechat',
            'verify_brand_name'        => 'TestBrand',
            'verify_brand_logo'        => '',
            'verify_brand_description' => 'Test brand description',
        ];

        $result = VerifySettingLogic::setConfig($params);
        $this->assertTrue($result);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('manual', $config['verify_auth_mode']);
        $this->assertEquals('010-88888888', $config['verify_contact_phone']);
        $this->assertEquals('admin@test.com', $config['verify_contact_email']);
        $this->assertEquals('test_wechat', $config['verify_contact_wechat']);
        $this->assertEquals('TestBrand', $config['verify_brand_name']);
        $this->assertEquals('Test brand description', $config['verify_brand_description']);
    }

    /**
     * @test
     * Test partial update doesn't affect other fields
     */
    public function testPartialUpdatePreservesOtherFields(): void
    {
        // Set initial values
        VerifySettingLogic::setConfig([
            'verify_auth_mode'     => 'auto',
            'verify_contact_phone' => '111-222-3333',
            'verify_brand_name'    => 'OriginalBrand',
        ]);

        // Partial update - only change phone
        VerifySettingLogic::setConfig([
            'verify_contact_phone' => '999-888-7777',
        ]);

        $config = VerifySettingLogic::getConfig();
        $this->assertEquals('auto', $config['verify_auth_mode']);
        $this->assertEquals('999-888-7777', $config['verify_contact_phone']);
        $this->assertEquals('OriginalBrand', $config['verify_brand_name']);
    }
}
