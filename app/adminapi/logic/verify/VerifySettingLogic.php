<?php

namespace app\adminapi\logic\verify;

use app\common\logic\BaseLogic;
use app\common\service\ConfigService;
use app\common\service\FileService;

/**
 * 授权验证系统设置逻辑
 * Class VerifySettingLogic
 * @package app\adminapi\logic\verify
 */
class VerifySettingLogic extends BaseLogic
{
    /**
     * @notes 获取系统设置
     * @return array
     */
    public static function getConfig(): array
    {
        return [
            // 授权发放模式: auto=自动发放, manual=人工审核
            'verify_auth_mode' => ConfigService::get('verify_setting', 'verify_auth_mode', 'auto'),
            // 客服联系方式
            'verify_contact_phone' => ConfigService::get('verify_setting', 'verify_contact_phone', ''),
            'verify_contact_email' => ConfigService::get('verify_setting', 'verify_contact_email', ''),
            'verify_contact_wechat' => ConfigService::get('verify_setting', 'verify_contact_wechat', ''),
            // 品牌信息
            'verify_brand_name' => ConfigService::get('verify_setting', 'verify_brand_name', ''),
            'verify_brand_logo' => FileService::getFileUrl(ConfigService::get('verify_setting', 'verify_brand_logo', '')),
            'verify_brand_description' => ConfigService::get('verify_setting', 'verify_brand_description', ''),
            // 正版验证Logo下载地址
            'verify_logo_download_url' => ConfigService::get('verify_setting', 'verify_logo_download_url', ''),
        ];
    }

    /**
     * @notes 保存系统设置
     * @param array $params
     * @return bool
     */
    public static function setConfig(array $params): bool
    {
        try {
            // 授权发放模式
            if (isset($params['verify_auth_mode'])) {
                $mode = $params['verify_auth_mode'];
                if (!in_array($mode, ['auto', 'manual'])) {
                    throw new \Exception('授权发放模式值无效');
                }
                ConfigService::set('verify_setting', 'verify_auth_mode', $mode);
            }

            // 客服联系方式
            if (array_key_exists('verify_contact_phone', $params)) {
                ConfigService::set('verify_setting', 'verify_contact_phone', $params['verify_contact_phone'] ?? '');
            }
            if (array_key_exists('verify_contact_email', $params)) {
                ConfigService::set('verify_setting', 'verify_contact_email', $params['verify_contact_email'] ?? '');
            }
            if (array_key_exists('verify_contact_wechat', $params)) {
                ConfigService::set('verify_setting', 'verify_contact_wechat', $params['verify_contact_wechat'] ?? '');
            }

            // 品牌信息
            if (array_key_exists('verify_brand_name', $params)) {
                ConfigService::set('verify_setting', 'verify_brand_name', $params['verify_brand_name'] ?? '');
            }
            if (array_key_exists('verify_brand_logo', $params)) {
                $logo = FileService::setFileUrl($params['verify_brand_logo'] ?? '');
                ConfigService::set('verify_setting', 'verify_brand_logo', $logo);
            }
            if (array_key_exists('verify_brand_description', $params)) {
                ConfigService::set('verify_setting', 'verify_brand_description', $params['verify_brand_description'] ?? '');
            }

            // 正版验证Logo下载地址
            if (array_key_exists('verify_logo_download_url', $params)) {
                ConfigService::set('verify_setting', 'verify_logo_download_url', $params['verify_logo_download_url'] ?? '');
            }

            return true;
        } catch (\Exception $e) {
            self::setError($e->getMessage());
            return false;
        }
    }
}
