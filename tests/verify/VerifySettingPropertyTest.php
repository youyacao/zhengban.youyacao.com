<?php

namespace tests\verify;

use PHPUnit\Framework\TestCase;
use app\adminapi\logic\verify\VerifySettingLogic;
use app\common\service\ConfigService;

/**
 * Feature: authorization-verification-system
 * Property 23: 系统设置往返一致性
 *
 * **Validates: Requirements 10.1**
 *
 * For any 系统设置值，保存后重新读取应返回与保存时一致的值。
 */
class VerifySettingPropertyTest extends TestCase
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
        foreach ($this->configKeys as $key) {
            $this->originalValues[$key] = ConfigService::get('verify_setting', $key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalValues as $key => $value) {
            if ($value !== null) {
                ConfigService::set('verify_setting', $key, $value);
            }
        }
    }

    /**
     * Generate a random phone string.
     */
    private function randomPhone(): string
    {
        $prefixes = ['138', '139', '150', '186', '177', '400'];
        $prefix = $prefixes[array_rand($prefixes)];
        return $prefix . '-' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999);
    }

    /**
     * Generate a random email string.
     */
    private function randomEmail(): string
    {
        $domains = ['example.com', 'test.org', 'demo.cn', 'mail.net'];
        $user = 'user_' . bin2hex(random_bytes(4));
        return $user . '@' . $domains[array_rand($domains)];
    }

    /**
     * Generate a random wechat ID string.
     */
    private function randomWechat(): string
    {
        return 'wx_' . bin2hex(random_bytes(6));
    }

    /**
     * Generate a random brand name.
     */
    private function randomBrandName(): string
    {
        $words = ['优雅草', 'TechCorp', 'Alpha', 'Beta', 'Gamma', '科技', '创新', 'Studio'];
        return $words[array_rand($words)] . '_' . bin2hex(random_bytes(3));
    }

    /**
     * Generate a random description string.
     */
    private function randomDescription(): string
    {
        $phrases = [
            '专注于正版授权验证服务',
            'Leading technology provider',
            '提供高质量的软件解决方案',
            'Innovative software solutions',
            '安全可靠的授权管理平台',
        ];
        return $phrases[array_rand($phrases)] . ' ' . bin2hex(random_bytes(4));
    }

    /**
     * Property 23: 系统设置往返一致性
     *
     * **Validates: Requirements 10.1**
     *
     * For any 系统设置值，保存后重新读取应返回与保存时一致的值。
     *
     * @test
     */
    public function testSettingsRoundTripConsistency(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate random values for all config keys
            $authMode = mt_rand(0, 1) === 0 ? 'auto' : 'manual';
            $phone = $this->randomPhone();
            $email = $this->randomEmail();
            $wechat = $this->randomWechat();
            $brandName = $this->randomBrandName();
            $brandDescription = $this->randomDescription();

            $params = [
                'verify_auth_mode'         => $authMode,
                'verify_contact_phone'     => $phone,
                'verify_contact_email'     => $email,
                'verify_contact_wechat'    => $wechat,
                'verify_brand_name'        => $brandName,
                'verify_brand_logo'        => '', // empty to avoid FileService URL transformation
                'verify_brand_description' => $brandDescription,
            ];

            // Save via setConfig
            $result = VerifySettingLogic::setConfig($params);
            $this->assertTrue($result, "Iteration $i: setConfig should return true");

            // Read via getConfig
            $config = VerifySettingLogic::getConfig();

            // Assert all values match (except brand_logo which may be transformed by FileService)
            $this->assertEquals(
                $authMode,
                $config['verify_auth_mode'],
                "Iteration $i: verify_auth_mode mismatch"
            );
            $this->assertEquals(
                $phone,
                $config['verify_contact_phone'],
                "Iteration $i: verify_contact_phone mismatch"
            );
            $this->assertEquals(
                $email,
                $config['verify_contact_email'],
                "Iteration $i: verify_contact_email mismatch"
            );
            $this->assertEquals(
                $wechat,
                $config['verify_contact_wechat'],
                "Iteration $i: verify_contact_wechat mismatch"
            );
            $this->assertEquals(
                $brandName,
                $config['verify_brand_name'],
                "Iteration $i: verify_brand_name mismatch"
            );
            $this->assertEquals(
                $brandDescription,
                $config['verify_brand_description'],
                "Iteration $i: verify_brand_description mismatch"
            );
        }
    }
}
