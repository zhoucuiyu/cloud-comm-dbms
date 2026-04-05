# 云网融合通信数据库管理系统
## Cloud-Network Convergence Communication DBMS

基于 PHP + MySQL 的企业级云网融合通信（UCaaS/CCaaS）数据库管理系统，支持 SIP 中继、分机管理、CDR 计费、IVR、DID 号码池、录音、计费等核心功能。

### 系统架构

```
├── config/          配置文件
├── public/          Web 根目录
│   ├── assets/     CSS/JS/图片
│   └── uploads/    上传文件/录音
├── src/             核心业务代码
│   ├── Db/         数据库抽象层
│   ├── Models/     数据模型
│   ├── Services/   业务服务层
│   ├── Controllers/控制器
│   ├── Middleware/ 中间件
│   ├── Api/        REST API
│   └── Utils/      工具类
├── views/           视图模板
├── logs/            日志目录
└── sql/             数据库 SQL 脚本
```

### 核心功能模块

| 模块 | 说明 |
|------|------|
| SIP 中继管理 | 注册式/对称/非对称 SIP Trunk 配置与监控 |
| 分机管理 | 分机注册、ACD 队列、呼叫分配 |
| CDR/通话详单 | 全量通话记录、计费、质检 |
| DID 号码池 | 号码分配、路由配置 |
| IVR 导航 | 多级语音导航配置 |
| 语音邮箱 | Voicemail 录制与管理 |
| 实时监控 | 在线分机、通道数、注册状态 |
| 计费系统 |费率、账户、预付费/后付费 |
| 系统管理 | 用户、角色、权限、审计日志 |

### 技术栈

- **后端**: PHP 8.1+ / 原生 PDO / MVC
- **数据库**: MySQL 8.0+
- **前端**: 原生 HTML5 + CSS3 + Vanilla JS（零依赖）
- **通信协议**: SIP (RFC 3261), RTP, WebSocket
- **Web 服务器**: Nginx / Apache

### 快速开始

```bash
# 1. 导入数据库
mysql -u root -p < sql/init.sql

# 2. 修改配置
cp config/config.example.php config/config.php
# 编辑 config.php 填入数据库信息

# 3. 配置 Web 服务器
# Nginx: 参考 docs/nginx.conf
# Apache: .htaccess 已就绪

# 4. 访问系统
# http://your-domain/public/
# 默认账号: admin / admin123
```

### 默认端口

| 服务 | 端口 |
|------|------|
| Web 管理界面 | 8080 |
| SIP 注册端口 | 5060 |
| SIP TLS | 5061 |
| WebSocket | 8088 |
| RTP 媒体 | 10000-60000 |

### License

MIT
