# 集成联调验证清单 - 授权验证系统

## 1. 后端控制器文件完整性 ✅

### 管理端 API (adminapi/controller/verify/)
| 控制器 | 文件存在 | 命名空间正确 | 继承 BaseAdminController |
|--------|---------|-------------|------------------------|
| AnnouncementController | ✅ | ✅ `app\adminapi\controller\verify` | ✅ |
| ProductSeriesController | ✅ | ✅ | ✅ |
| PackageController | ✅ | ✅ | ✅ |
| FieldTemplateController | ✅ | ✅ | ✅ |
| AuthorizationController | ✅ | ✅ | ✅ |
| VerifyOrderController | ✅ | ✅ | ✅ |
| VerifyWorkbenchController | ✅ | ✅ | ✅ |
| VerifySettingController | ✅ | ✅ | ✅ |

### 客户端 API (api/controller/verify/)
| 控制器 | 文件存在 | 命名空间正确 | 继承 BaseApiController | notNeedLogin |
|--------|---------|-------------|----------------------|-------------|
| QueryController | ✅ | ✅ `app\api\controller\verify` | ✅ | `['search']` |
| AnnouncementController | ✅ | ✅ | ✅ | `['lists', 'detail']` |
| ProductController | ✅ | ✅ | ✅ | `['seriesList', 'detail', 'fieldTemplates']` |
| OrderController | ✅ | ✅ | ✅ | `['submit', 'prepay', 'payStatus', 'detail']` |

## 2. 路由配置 ✅

LikeAdmin 使用自动路由，URL 模式为：
- 管理端: `/adminapi/verify.{controllerName}/{methodName}`
- 客户端: `/api/verify.{controllerName}/{methodName}`

### adminapi/config/route.php
- ✅ 全局中间件链：InitMiddleware → LoginMiddleware → AuthMiddleware → CheckDemoMiddleware → EncryDemoDataMiddleware
- ✅ 自动覆盖所有 verify 模块控制器

### api/config/route.php
- ✅ 全局中间件链：InitMiddleware → LoginMiddleware
- ✅ 自动覆盖所有 verify 模块控制器
- ✅ 各控制器通过 `$notNeedLogin` 数组声明免登录方法

## 3. 管理后台前端 API ↔ 后端控制器对照 ✅

### 公告管理 (admin/src/api/verify/announcement.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| announcementLists | GET /verify.announcement/lists | AnnouncementController::lists() | ✅ |
| announcementDetail | GET /verify.announcement/detail | AnnouncementController::detail() | ✅ |
| announcementAdd | POST /verify.announcement/add | AnnouncementController::add() | ✅ |
| announcementEdit | POST /verify.announcement/edit | AnnouncementController::edit() | ✅ |
| announcementDelete | POST /verify.announcement/delete | AnnouncementController::delete() | ✅ |

> 注：后端还有 updateStatus/setTop 方法，前端视图未直接调用（通过 edit 实现），不影响功能。

### 产品系列管理 (admin/src/api/verify/productSeries.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| productSeriesLists | GET /verify.productSeries/lists | ProductSeriesController::lists() | ✅ |
| productSeriesDetail | GET /verify.productSeries/detail | ProductSeriesController::detail() | ✅ |
| productSeriesAdd | POST /verify.productSeries/add | ProductSeriesController::add() | ✅ |
| productSeriesEdit | POST /verify.productSeries/edit | ProductSeriesController::edit() | ✅ |
| productSeriesDelete | POST /verify.productSeries/delete | ProductSeriesController::delete() | ✅ |

### 套餐管理 (admin/src/api/verify/package.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| packageLists | GET /verify.package/lists | PackageController::lists() | ✅ |
| packageDetail | GET /verify.package/detail | PackageController::detail() | ✅ |
| packageAdd | POST /verify.package/add | PackageController::add() | ✅ |
| packageEdit | POST /verify.package/edit | PackageController::edit() | ✅ |
| packageDelete | POST /verify.package/delete | PackageController::delete() | ✅ |

### 字段模板管理 (admin/src/api/verify/fieldTemplate.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| fieldTemplateLists | GET /verify.fieldTemplate/lists | FieldTemplateController::lists() | ✅ |
| fieldTemplateDetail | GET /verify.fieldTemplate/detail | FieldTemplateController::detail() | ✅ |
| fieldTemplateAdd | POST /verify.fieldTemplate/add | FieldTemplateController::add() | ✅ |
| fieldTemplateEdit | POST /verify.fieldTemplate/edit | FieldTemplateController::edit() | ✅ |
| fieldTemplateDelete | POST /verify.fieldTemplate/delete | FieldTemplateController::delete() | ✅ |

### 授权记录管理 (admin/src/api/verify/authorization.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| authorizationLists | GET /verify.authorization/lists | AuthorizationController::lists() | ✅ |
| authorizationDetail | GET /verify.authorization/detail | AuthorizationController::detail() | ✅ |
| authorizationAdd | POST /verify.authorization/add | AuthorizationController::add() | ✅ |
| authorizationEdit | POST /verify.authorization/edit | AuthorizationController::edit() | ✅ |
| authorizationDelete | POST /verify.authorization/delete | AuthorizationController::delete() | ✅ |
| authorizationImport | POST /verify.authorization/import | AuthorizationController::import() | ✅ |
| authorizationExport | GET /verify.authorization/export | AuthorizationController::export() | ✅ |

### 订单管理 (admin/src/api/verify/order.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| orderLists | GET /verify.verifyOrder/lists | VerifyOrderController::lists() | ✅ |
| orderDetail | GET /verify.verifyOrder/detail | VerifyOrderController::detail() | ✅ |
| orderAudit | POST /verify.verifyOrder/audit | VerifyOrderController::audit() | ✅ |

### 仪表盘 (admin/src/api/verify/workbench.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| workbenchIndex | GET /verify.verifyWorkbench/index | VerifyWorkbenchController::index() | ✅ |

### 系统设置 (admin/src/api/verify/setting.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| getConfig | GET /verify.verifySetting/getConfig | VerifySettingController::getConfig() | ✅ |
| setConfig | POST /verify.verifySetting/setConfig | VerifySettingController::setConfig() | ✅ |

## 4. 客户前台 API ↔ 后端控制器对照 ✅

### 查询 (pc/src/api/query.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| querySearch | POST /verify.query/search | QueryController::search() | ✅ |

### 公告 (pc/src/api/announcement.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| getAnnouncementList | GET /verify.announcement/lists | AnnouncementController::lists() | ✅ |
| getAnnouncementDetail | GET /verify.announcement/detail | AnnouncementController::detail() | ✅ |

### 产品 (pc/src/api/product.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| getProductSeriesList | GET /verify.product/seriesList | ProductController::seriesList() | ✅ |
| getProductDetail | GET /verify.product/detail | ProductController::detail() | ✅ |

### 订单 (pc/src/api/order.ts)
| 前端 API 函数 | 请求 URL | 后端方法 | 匹配 |
|--------------|---------|---------|------|
| getFieldTemplatesByProduct | GET /verify.product/fieldTemplates | ProductController::fieldTemplates() | ✅ (已修复) |
| submitOrder | POST /verify.order/submit | OrderController::submit() | ✅ |
| prepayOrder | POST /verify.order/prepay | OrderController::prepay() | ✅ (已补充) |
| getPayStatus | GET /verify.order/payStatus | OrderController::payStatus() | ✅ (已补充) |
| getOrderDetail | GET /verify.order/detail | OrderController::detail() | ✅ |

## 5. 支付回调流程 ✅

### PayNotifyLogic::verify_order() 回调处理
- ✅ 通过 `order_sn` 查找订单
- ✅ 更新支付状态 `pay_status = 1`
- ✅ 记录支付时间和交易号
- ✅ 读取 `verify_auth_mode` 配置
- ✅ 自动模式：生成 AuthorizationRecord，订单状态 → COMPLETED
- ✅ 人工审核模式：订单状态 → PAID_PENDING_REVIEW
- ✅ 使用数据库事务保证一致性

## 6. 修复记录

### 修复 1: 字段模板接口缺失
- **问题**: `pc/src/api/order.ts` 调用 `/verify.fieldTemplate/listByProduct`，但该端点不存在于任何后端控制器
- **修复**: 
  - 在 `ProductController` 添加 `fieldTemplates()` 方法
  - 在 `ProductLogic` 添加 `fieldTemplates()` 方法
  - 更新 `pc/src/api/order.ts` URL 为 `/verify.product/fieldTemplates`
  - 将 `fieldTemplates` 加入 `$notNeedLogin` 数组

### 修复 2: 客户端缺少支付相关 API 函数
- **问题**: `pc/src/api/order.ts` 缺少 `prepay` 和 `payStatus` 对应的前端 API 函数
- **修复**: 添加 `prepayOrder()` 和 `getPayStatus()` 函数
