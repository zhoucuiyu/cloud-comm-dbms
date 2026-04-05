CREATE TABLE IF NOT EXISTS `cdr_record` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `call_id` VARCHAR(128) NOT NULL COMMENT '呼叫ID(UUID)',
    `clid` VARCHAR(128) DEFAULT NULL COMMENT '主叫号码',
    `clid_name` VARCHAR(128) DEFAULT NULL COMMENT '主叫名称',
    `src` VARCHAR(64) DEFAULT NULL COMMENT '源号码',
    `dst` VARCHAR(64) DEFAULT NULL COMMENT '目标号码',
    `trunk_id` INT UNSIGNED DEFAULT NULL COMMENT '中继ID',
    `extension_id` INT UNSIGNED DEFAULT NULL COMMENT '分机ID',
    `queue_id` INT UNSIGNED DEFAULT NULL COMMENT '队列ID',
    `did_id` INT UNSIGNED DEFAULT NULL COMMENT 'DID ID',
    `direction` ENUM('inbound','outbound','internal') NOT NULL COMMENT '呼叫方向',
    `disposition` ENUM('ANSWERED','NO ANSWER','BUSY','FAILED','CONGESTED') NOT NULL COMMENT '呼叫结果',
    `dialstatus` VARCHAR(64) DEFAULT NULL COMMENT 'Dial状态',
    `duration` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '通话时长(秒)',
    `billsec` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '计费时长(秒)',
    `start_time` DATETIME NOT NULL COMMENT '开始时间',
    `answer_time` DATETIME DEFAULT NULL COMMENT '应答时间',
    `end_time` DATETIME DEFAULT NULL COMMENT '结束时间',
    `ring_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '振铃时长(秒)',
    `wait_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '等待时长(秒)',
    `cost` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT '通话费用',
    `rate_id` INT UNSIGNED DEFAULT NULL COMMENT '费率ID',
    `account_id` INT UNSIGNED DEFAULT NULL COMMENT '计费账户',
    `recording_url` VARCHAR(512) DEFAULT NULL COMMENT '录音URL',
    `is_recorded` TINYINT NOT NULL DEFAULT 0 COMMENT '是否有录音',
    `is_billed` TINYINT NOT NULL DEFAULT 0 COMMENT '是否已计费',
    `hangup_cause` VARCHAR(128) DEFAULT NULL COMMENT '挂机原因',
    `hangup_party` VARCHAR(16) DEFAULT NULL COMMENT '挂机方：caller|callee',
    `user_field` VARCHAR(255) DEFAULT NULL COMMENT '用户自定义字段',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_callid` (`call_id`),
    INDEX `idx_src` (`src`),
    INDEX `idx_dst` (`dst`),
    INDEX `idx_direction` (`direction`),
    INDEX `idx_disposition` (`disposition`),
    INDEX `idx_start_time` (`start_time`),
    INDEX `idx_extension` (`extension_id`),
    INDEX `idx_trunk` (`trunk_id`),
    INDEX `idx_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通话详单表';

-- ----------------------------
-- 7. 语音邮箱
-- ----------------------------

CREATE TABLE IF NOT EXISTS `voicemail` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `mailbox` VARCHAR(32) NOT NULL COMMENT '邮箱号(同分机号)',
    `extension_id` INT UNSIGNED DEFAULT NULL COMMENT '关联分机',
    `password` VARCHAR(16) NOT NULL COMMENT '邮箱密码',
    `name` VARCHAR(128) DEFAULT NULL COMMENT '用户名',
    `email` VARCHAR(255) DEFAULT NULL COMMENT '转发邮箱',
    `attach_audio` TINYINT NOT NULL DEFAULT 1 COMMENT '是否发送附件',
    `attach_format` VARCHAR(16) NOT NULL DEFAULT 'wav' COMMENT '附件格式',
    `delete_after_email` TINYINT NOT NULL DEFAULT 0 COMMENT '邮件发送后删除',
    `imap_server` VARCHAR(255) DEFAULT NULL COMMENT 'IMAP服务器',
    `max_messages` INT UNSIGNED NOT NULL DEFAULT 100 COMMENT '最大消息数',
    `new_messages` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '新消息数',
    `old_messages` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '旧消息数',
    `urg_messages` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '紧急消息数',
    `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态',
    `last_checked_at` DATETIME DEFAULT NULL COMMENT '最后检查时间',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_mailbox` (`mailbox`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='语音邮箱表';

CREATE TABLE IF NOT EXISTS `voicemail_message` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `voicemail_id` INT UNSIGNED NOT NULL COMMENT '邮箱ID',
    `msg_id` VARCHAR(64) NOT NULL COMMENT '消息ID',
    `dir` VARCHAR(255) NOT NULL COMMENT '文件目录',
    `macrocontext` TINYINT NOT NULL DEFAULT 0,
    `callerid` VARCHAR(128) DEFAULT NULL COMMENT '来电者ID',
    `origdate` VARCHAR(64) DEFAULT NULL COMMENT '原始日期',
    `origtime` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '原始时间戳',
    `duration` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '时长(秒)',
    `flag` VARCHAR(32) DEFAULT NULL COMMENT '标记',
    `category` VARCHAR(64) DEFAULT NULL COMMENT '分类',
    `read` TINYINT NOT NULL DEFAULT 0 COMMENT '是否已读',
    `urgent` TINYINT NOT NULL DEFAULT 0 COMMENT '是否紧急',
    `deleted` TINYINT NOT NULL DEFAULT 0 COMMENT '是否已删除',
    `file_path` VARCHAR(512) DEFAULT NULL COMMENT '录音文件路径',
    `transcription` TEXT DEFAULT NULL COMMENT '语音转文字',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_voicemail` (`voicemail_id`),
    INDEX `idx_read` (`read`),
    INDEX `idx_deleted` (`deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='语音邮件消息表';

-- ----------------------------
-- 8. 计费系统
-- ----------------------------

CREATE TABLE IF NOT EXISTS `billing_account` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `account_number` VARCHAR(64) NOT NULL UNIQUE COMMENT '账户号',
    `name` VARCHAR(128) NOT NULL COMMENT '账户名称',
    `type` ENUM('prepaid','postpaid') NOT NULL DEFAULT 'prepaid' COMMENT '账户类型',
    `balance` DECIMAL(12,4) NOT NULL DEFAULT 0.0000 COMMENT '当前余额',
    `credit_limit` DECIMAL(12,4) NOT NULL DEFAULT 0.0000 COMMENT '信用额度(后付费)',
    `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '货币',
    `tax_rate` DECIMAL(5,4) NOT NULL DEFAULT 0.0000 COMMENT '税率',
    `discount_rate` DECIMAL(5,4) NOT NULL DEFAULT 1.0000 COMMENT '折扣率',
    `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态',
    `contact_name` VARCHAR(128) DEFAULT NULL COMMENT '联系人',
    `contact_email` VARCHAR(255) DEFAULT NULL COMMENT '联系邮箱',
    `contact_phone` VARCHAR(32) DEFAULT NULL COMMENT '联系电话',
    `billing_email` VARCHAR(255) DEFAULT NULL COMMENT '账单发送邮箱',
    `billing_cycle` ENUM('monthly','weekly','daily') NOT NULL DEFAULT 'monthly' COMMENT '账单周期',
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_status` (`status`),
    INDEX `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='计费账户表';

CREATE TABLE IF NOT EXISTS `billing_rate` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(128) NOT NULL COMMENT '费率名称',
    `code` VARCHAR(64) NOT NULL UNIQUE COMMENT '费率代码',
    `type` ENUM('inbound','outbound','internal','did') NOT NULL COMMENT '费率类型',
    `destination_pattern` VARCHAR(128) NOT NULL DEFAULT '_X.' COMMENT '号码匹配模式',
    `description` VARCHAR(512) DEFAULT NULL COMMENT '描述',
    `connection_fee` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT '连接费',
    `rate_per_minute` DECIMAL(10,4) NOT NULL DEFAULT 0.0000 COMMENT '每分钟费率',
    `billing_block` INT UNSIGNED NOT NULL DEFAULT 60 COMMENT '计费单元(秒)',
    `minimal_billable` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '最小计费时长(秒)',
    `free_seconds` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '免费时长(秒)',
    `peak_rate_multiplier` DECIMAL(5,2) NOT NULL DEFAULT 1.00 COMMENT '高峰期费率倍数',
    `offpeak_rate_multiplier` DECIMAL(5,2) NOT NULL DEFAULT 1.00 COMMENT '非高峰期费率倍数',
    `peak_start` TIME DEFAULT NULL COMMENT '高峰期开始时间',
    `peak_end` TIME DEFAULT NULL COMMENT '高峰期结束时间',
    `effective_from` DATE NOT NULL COMMENT '生效日期',
    `effective_to` DATE DEFAULT NULL COMMENT '失效日期',
    `priority` INT NOT NULL DEFAULT 0 COMMENT '优先级',
    `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_type` (`type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_effective` (`effective_from`, `effective_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='费率表';

CREATE TABLE IF NOT EXISTS `billing_transaction` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `account_id` INT UNSIGNED NOT NULL COMMENT '账户ID',
    `type` ENUM('charge','refund','adjustment','call','monthly_fee','setup_fee') NOT NULL COMMENT '交易类型',
    `amount` DECIMAL(12,4) NOT NULL COMMENT '金额(正=入,负=出)',
    `balance_before` DECIMAL(12,4) NOT NULL COMMENT '交易前余额',
    `balance_after` DECIMAL(12,4) NOT NULL COMMENT '交易后余额',
    `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY',
    `reference_id` VARCHAR(128) DEFAULT NULL COMMENT '关联记录ID(如CDR ID)',
    `description` VARCHAR(512) DEFAULT NULL COMMENT '描述',
    `payment_method` VARCHAR(32) DEFAULT NULL COMMENT '支付方式',
    `transaction_ref` VARCHAR(128) DEFAULT NULL COMMENT '第三方交易号',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_account` (`account_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='账单交易表';

-- ----------------------------
-- 9. 录音管理
-- ----------------------------

CREATE TABLE IF NOT EXISTS `recording` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `call_id` VARCHAR(128) DEFAULT NULL COMMENT '关联呼叫ID',
    `cdr_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'CDR记录ID',
    `extension_id` INT UNSIGNED DEFAULT NULL COMMENT '分机ID',
    `filename` VARCHAR(255) NOT NULL COMMENT '文件名',
    `original_name` VARCHAR(255) DEFAULT NULL COMMENT '原始文件名',
    `file_path` VARCHAR(512) NOT NULL COMMENT '存储路径',
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '文件大小(字节)',
    `duration` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '时长(秒)',
    `format` VARCHAR(16) NOT NULL DEFAULT 'wav' COMMENT '格式',
    `codec` VARCHAR(32) DEFAULT NULL COMMENT '编解码',
    `sample_rate` INT UNSIGNED DEFAULT NULL COMMENT '采样率',
    `channels` TINYINT UNSIGNED DEFAULT NULL COMMENT '声道数',
    `type` ENUM('call','voicemail','announcement','monitor') NOT NULL DEFAULT 'call' COMMENT '录音类型',
    `uploaded_by` INT UNSIGNED DEFAULT NULL COMMENT '上传用户',
    `description` VARCHAR(512) DEFAULT NULL COMMENT '描述',
    `transcription` TEXT DEFAULT NULL COMMENT '语音转文字',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_call_id` (`call_id`),
    INDEX `idx_cdr` (`cdr_id`),
    INDEX `idx_extension` (`extension_id`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='录音表';

-- ----------------------------
-- 10. 系统公告
-- ----------------------------

CREATE TABLE IF NOT EXISTS `announcement` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL COMMENT '标题',
    `content` TEXT NOT NULL COMMENT '内容',
    `type` ENUM('info','warning','danger','success') NOT NULL DEFAULT 'info' COMMENT '类型',
    `priority` INT NOT NULL DEFAULT 0 COMMENT '优先级',
    `target` VARCHAR(64) NOT NULL DEFAULT 'all' COMMENT '目标：all|admin|user',
    `target_ids` JSON DEFAULT NULL COMMENT '指定用户ID列表',
    `effective_from` DATETIME NOT NULL COMMENT '生效时间',
    `effective_to` DATETIME DEFAULT NULL COMMENT '失效时间',
    `is_pinned` TINYINT NOT NULL DEFAULT 0 COMMENT '是否置顶',
    `is_read` TINYINT NOT NULL DEFAULT 0 COMMENT '是否已读(对当前用户)',
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_effective` (`effective_from`, `effective_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统公告表';

-- ----------------------------
-- 初始化数据
-- ----------------------------

-- 超级管理员角色
INSERT INTO `sys_role` (`name`, `slug`, `description`, `permissions`, `is_system`) VALUES
('超级管理员', 'super_admin', '拥有系统所有权限', '["*"]', 1),
('管理员', 'admin', '系统管理员', '["*"]', 1),
('运维', 'operator', '运维人员', '["read:*", "write:extensions", "write:trunks", "read:cdr", "write:system"]', 1),
('普通用户', 'user', '普通用户', '["read:own"]', 1);

-- 默认管理员账号 (密码: admin123)
INSERT INTO `sys_user` (`username`, `password`, `real_name`, `email`, `role_id`, `status`) VALUES
('admin', '$argon2id$v=19$m=65536,t=4,p=1$YWJjZGVmZ2hpamtsbW5vcA$qVj4pV8Q9j5mP4f5K1v3hJ0zO2lH8dIuYnK8pQ4v5g', '系统管理员', 'admin@cloudcomm.local', 1, 1);

-- SIP 拨号上下文
INSERT INTO `sys_config` (`category`, `key`, `value`, `type`, `label`, `description`) VALUES
('dialplan', 'default_context', 'default', 'string', '默认拨号上下文', '默认分机拨号上下文'),
('dialplan', 'international_prefix', '00', 'string', '国际前缀', '拨打国际电话的前缀'),
('dialplan', 'national_prefix', '0', 'string', '国内长途前缀', '拨打国内长途的前缀'),
('system', 'max_concurrent_calls', '500', 'number', '最大并发呼叫数', '系统允许的最大并发呼叫数'),
('system', 'call_recording_path', '/var/spool/asterisk/recording', 'string', '录音存储路径', ''),
('system', 'voicemail_path', '/var/spool/asterisk/voicemail', 'string', '语音邮箱路径', ''),
('system', 'codec_preference', 'alaw,ulaw,g729,g723', 'string', '编解码优先级', 'SIP编解码优先级列表'),
('smtp', 'host', '', 'string', 'SMTP服务器', '邮件发送服务器'),
('smtp', 'port', '587', 'number', 'SMTP端口', ''),
('smtp', 'username', '', 'string', 'SMTP用户名', ''),
('smtp', 'password', '', 'string', 'SMTP密码', ''),
('smtp', 'from_address', '', 'string', '发件人地址', ''),
('smtp', 'from_name', 'CloudComm System', 'string', '发件人名称', '');

SET FOREIGN_KEY_CHECKS = 1;
