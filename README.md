# 优雅草正版查询系统 - 服务端

## 项目介绍

优雅草正版查询系统是一个用于验证和管理授权的完整解决方案。本仓库包含服务端代码和后台管理前端代码。

- **服务端**: 基于 ThinkPHP 8.0 框架开发的 RESTful API
- **后台管理前端**: 位于 `src/admin` 目录，基于 Vue 3 + Element Plus 开发
- **前台展示前端**: 独立仓库 [zhengban-front](https://gitee.com/youyacao/zhengban-front)

## 技术栈

### 服务端
- PHP >= 8.0
- ThinkPHP 8.0
- MySQL 数据库
- 支持阿里云 OSS、腾讯云 COS、七牛云存储
- 集成微信支付、支付宝支付
- 集成阿里云短信、腾讯云短信

### 后台管理前端
- Vue 3
- Element Plus
- TypeScript
- Vite

## 环境要求

- PHP >= 8.0
- MySQL >= 5.7
- Composer
- Node.js >= 16.x (用于构建后台前端)
- Nginx 或 Apache

## 快速开始

### 1. 上传代码到服务器

将本仓库代码上传到服务器的 Web 目录（如 `/www/wwwroot/yourdomain.com`）

```bash
git clone https://gitee.com/youyacao/zhengban-server.git
cd zhengban-server
```

### 2. 安装依赖

```bash
# 安装 PHP 依赖
composer install

# 如果需要重新构建后台前端
cd src/admin
npm install
npm run build
```

### 3. 配置环境变量

复制环境配置文件并修改数据库配置：

```bash
cp .example.env .env
```

编辑 `.env` 文件，配置数据库信息：

```ini
APP_DEBUG = false

[APP]
DEFAULT_TIMEZONE = Asia/Shanghai

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = your_database_name
USERNAME = your_username
PASSWORD = your_password
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = false
PREFIX = la_

[LANG]
default_lang = zh-cn

[PROJECT]
UNIQUE_IDENTIFICATION = likeadmin
DEMO_ENV = false
```

### 4. 配置伪静态

#### Nginx 配置

在 Nginx 配置文件中添加以下规则：

```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php?s=$1 last;
        break;
    }
}

location ~ \.php$ {
    fastcgi_pass unix:/tmp/php-cgi.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

#### Apache 配置

项目已包含 `.htaccess` 文件，确保 Apache 已启用 `mod_rewrite` 模块。

### 5. 运行安装程序

访问 `http://yourdomain.com/install` 进行系统安装：

1. 检查环境要求
2. 配置数据库信息
3. 设置管理员账号
4. 完成安装

### 6. 导入数据库

从优雅草论坛下载数据库文件，然后导入到 MySQL：

```bash
mysql -u your_username -p your_database_name < database.sql
```

或使用 phpMyAdmin 等工具导入数据库文件。

### 7. 设置目录权限

确保以下目录具有写入权限：

```bash
chmod -R 755 runtime
chmod -R 755 public/uploads
```

### 8. 访问系统

- 前台地址: `http://yourdomain.com`
- 后台地址: `http://yourdomain.com/admin`
- 默认管理员账号: 安装时设置

## 目录结构

```
verify-server/
├── app/                    # 应用目录
│   ├── adminapi/          # 后台 API
│   ├── api/               # 前台 API
│   ├── common/            # 公共模块
│   └── index/             # 首页模块
├── config/                # 配置文件
├── public/                # 公共资源目录
│   ├── admin/            # 后台前端构建文件
│   ├── install/          # 安装程序
│   └── uploads/          # 上传文件目录
├── route/                 # 路由配置
├── runtime/               # 运行时目录
├── src/                   # 源码目录
│   └── admin/            # 后台前端源码
├── vendor/                # Composer 依赖
├── .env                   # 环境配置文件
├── composer.json          # Composer 配置
└── think                  # 命令行工具
```

## 常用命令

```bash
# 清除缓存
php think clear

# 查看路由列表
php think route:list

# 生成数据表
php think migrate:run

# 运行队列
php think queue:work
```

## 常见问题

### 1. 安装后无法访问

- 检查伪静态配置是否正确
- 检查 `runtime` 和 `public/uploads` 目录权限
- 查看 `runtime/log` 目录下的错误日志

### 2. 数据库连接失败

- 检查 `.env` 文件中的数据库配置
- 确认数据库服务已启动
- 检查数据库用户权限

### 3. 上传文件失败

- 检查 `public/uploads` 目录权限
- 检查 PHP 上传大小限制配置

## 相关链接

- 前台展示前端: [https://gitee.com/youyacao/zhengban-front](https://gitee.com/youyacao/zhengban-front)
- 优雅草论坛: [https://www.youyacao.com](https://www.youyacao.com)

## 开源协议

Apache-2.0 License

## 技术支持

如有问题，请访问优雅草论坛获取支持。
