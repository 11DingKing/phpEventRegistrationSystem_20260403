-- -*- coding: utf-8 -*-
-- 单页活动报名登记管理系统 - SQLite 数据库初始化脚本
-- 编码: UTF-8

-- ========================================
-- 表结构定义
-- ========================================

-- 管理员表
CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    real_name VARCHAR(50),
    role VARCHAR(20) DEFAULT 'admin',
    status INTEGER DEFAULT 1,
    last_login_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 密码重置令牌表
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_id INTEGER NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);
CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_token ON password_reset_tokens(token);
CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_expires ON password_reset_tokens(expires_at);

-- 登录日志表
CREATE TABLE IF NOT EXISTS login_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_id INTEGER NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    device_info VARCHAR(255),
    login_status INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- 活动表
CREATE TABLE IF NOT EXISTS activities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    content TEXT,
    cover_image VARCHAR(500),
    share_title VARCHAR(200),
    share_desc VARCHAR(500),
    share_image VARCHAR(500),
    status INTEGER DEFAULT 0,
    start_time DATETIME,
    end_time DATETIME,
    view_count INTEGER DEFAULT 0,
    created_by INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- 活动轮播图表
CREATE TABLE IF NOT EXISTS activity_banners (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    link_url VARCHAR(500),
    sort_order INTEGER DEFAULT 0,
    status INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
);

-- 套餐表
CREATE TABLE IF NOT EXISTS packages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    payment_type VARCHAR(20) DEFAULT 'fixed',
    fixed_amount DECIMAL(10,2) DEFAULT 0.00,
    min_amount DECIMAL(10,2) DEFAULT 0.00,
    max_amount DECIMAL(10,2) DEFAULT 0.00,
    stock INTEGER DEFAULT -1,
    sold_count INTEGER DEFAULT 0,
    sort_order INTEGER DEFAULT 0,
    status INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE
);

-- 表单字段表
CREATE TABLE IF NOT EXISTS form_fields (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    package_id INTEGER NOT NULL,
    field_name VARCHAR(50) NOT NULL,
    field_label VARCHAR(100) NOT NULL,
    field_type VARCHAR(30) DEFAULT 'text',
    field_options TEXT,
    validation_rules TEXT,
    placeholder VARCHAR(200),
    default_value VARCHAR(500),
    is_required INTEGER DEFAULT 0,
    sort_order INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

-- 报名记录表
CREATE TABLE IF NOT EXISTS registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activity_id INTEGER NOT NULL,
    package_id INTEGER NOT NULL,
    order_no VARCHAR(32) NOT NULL UNIQUE,
    form_data TEXT,
    amount DECIMAL(10,2) DEFAULT 0.00,
    payment_status VARCHAR(20) DEFAULT 'pending',
    wechat_transaction_id VARCHAR(64),
    wechat_openid VARCHAR(128),
    paid_at DATETIME,
    refund_amount DECIMAL(10,2) DEFAULT 0.00,
    refund_at DATETIME,
    refund_reason VARCHAR(500),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id),
    FOREIGN KEY (package_id) REFERENCES packages(id)
);

-- 微信配置表
CREATE TABLE IF NOT EXISTS wechat_config (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    app_id VARCHAR(50),
    app_secret VARCHAR(100),
    mch_id VARCHAR(50),
    api_key VARCHAR(100),
    api_v3_key VARCHAR(100),
    cert_pem TEXT,
    key_pem TEXT,
    notify_url VARCHAR(500),
    status INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 邮件配置表
CREATE TABLE IF NOT EXISTS mail_config (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    mail_driver VARCHAR(20) DEFAULT 'log',
    smtp_host VARCHAR(255),
    smtp_port INTEGER DEFAULT 25,
    smtp_username VARCHAR(255),
    smtp_password VARCHAR(255),
    smtp_encryption VARCHAR(20),
    mail_from_address VARCHAR(255),
    mail_from_name VARCHAR(100),
    status INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 邮件配置初始化
INSERT INTO mail_config (mail_driver, status) VALUES ('log', 1);

-- 系统配置表
CREATE TABLE IF NOT EXISTS system_config (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    config_key VARCHAR(50) NOT NULL UNIQUE,
    config_value TEXT,
    config_type VARCHAR(20) DEFAULT 'string',
    description VARCHAR(200),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 文件上传记录表
CREATE TABLE IF NOT EXISTS uploads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    original_name VARCHAR(255),
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INTEGER DEFAULT 0,
    mime_type VARCHAR(100),
    uploaded_by INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES admins(id)
);

-- ========================================
-- 索引创建
-- ========================================

CREATE INDEX IF NOT EXISTS idx_login_logs_admin_id ON login_logs(admin_id);
CREATE INDEX IF NOT EXISTS idx_login_logs_created_at ON login_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_activities_status ON activities(status);
CREATE INDEX IF NOT EXISTS idx_activities_slug ON activities(slug);
CREATE INDEX IF NOT EXISTS idx_activities_created_at ON activities(created_at);
CREATE INDEX IF NOT EXISTS idx_activity_banners_activity_id ON activity_banners(activity_id);
CREATE INDEX IF NOT EXISTS idx_packages_activity_id ON packages(activity_id);
CREATE INDEX IF NOT EXISTS idx_form_fields_package_id ON form_fields(package_id);
CREATE INDEX IF NOT EXISTS idx_registrations_activity_id ON registrations(activity_id);
CREATE INDEX IF NOT EXISTS idx_registrations_package_id ON registrations(package_id);
CREATE INDEX IF NOT EXISTS idx_registrations_order_no ON registrations(order_no);
CREATE INDEX IF NOT EXISTS idx_registrations_payment_status ON registrations(payment_status);
CREATE INDEX IF NOT EXISTS idx_registrations_created_at ON registrations(created_at);

-- ========================================
-- 测试账号数据（密码使用 password_hash 加密）
-- admin123 的 bcrypt hash
-- ========================================

-- 测试管理员账号
INSERT INTO admins (username, password, email, real_name, role, status, created_at) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@example.com', '超级管理员', 'superadmin', 1, datetime('now')),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager@example.com', '运营经理', 'admin', 1, datetime('now')),
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operator@example.com', '运营专员', 'operator', 1, datetime('now'));

-- ========================================
-- 示例活动数据
-- ========================================

INSERT INTO activities (title, slug, description, content, cover_image, share_title, share_desc, share_image, status, start_time, end_time, view_count, created_by, created_at) VALUES
('2026年度技术分享大会', 'tech-summit-2026', '汇聚行业顶尖技术专家，分享最新技术趋势与实践经验', '<h2>活动简介</h2><p>2026年度技术分享大会是一场面向开发者的技术盛宴，我们邀请了来自各大互联网公司的技术专家，分享他们在前沿技术领域的探索与实践。</p><h2>活动亮点</h2><ul><li>AI/大模型技术实践分享</li><li>云原生架构设计经验</li><li>前端工程化最佳实践</li><li>技术团队管理心得</li></ul><h2>活动时间</h2><p>2026年6月15日 09:00-18:00</p><h2>活动地点</h2><p>深圳市南山区科技园国际会议中心</p>', 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800', '2026技术分享大会邀您参加', '汇聚技术精英，共探行业前沿', 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=400', 1, '2026-06-15 09:00:00', '2026-06-15 18:00:00', 1256, 1, '2026-01-15 10:00:00'),

('春季户外徒步活动', 'spring-hiking-2026', '走进大自然，感受春天的气息，与志同道合的朋友一起徒步', '<h2>活动介绍</h2><p>春暖花开的季节，让我们一起走出办公室，感受大自然的美好。本次活动将带领大家徒步穿越风景秀丽的山林，呼吸新鲜空气，放松身心。</p><h2>活动路线</h2><p>城市公园 → 山林步道 → 观景平台 → 山顶营地</p><h2>注意事项</h2><ul><li>请穿着舒适的运动鞋</li><li>自备饮用水和简单干粮</li><li>注意防晒，建议携带帽子</li></ul>', 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=800', '春季户外徒步，一起出发', '走进自然，放松身心', 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=400', 1, '2026-04-12 08:00:00', '2026-04-12 17:00:00', 856, 1, '2026-02-01 14:00:00'),

('职场技能提升训练营', 'career-bootcamp-2026', '系统化提升职场核心技能，助力职业发展', '<h2>课程内容</h2><p>本训练营涵盖职场必备的核心技能，通过理论讲解和实战演练，帮助学员快速提升职场竞争力。</p><h2>课程模块</h2><ul><li>高效沟通与表达</li><li>时间管理与效率提升</li><li>项目管理基础</li><li>职业规划与发展</li></ul><h2>适合人群</h2><p>职场新人、希望提升技能的在职人员</p>', 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=800', '职场技能训练营报名中', '系统提升核心技能', 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=400', 1, '2026-05-20 09:00:00', '2026-05-22 17:00:00', 623, 2, '2026-03-10 09:00:00'),

('亲子DIY手工坊', 'family-diy-workshop', '增进亲子感情，激发创造力的手工DIY活动', '<h2>活动内容</h2><p>本次亲子手工坊将带领家长和孩子一起完成精美的手工作品，在动手实践中增进亲子感情，培养孩子的创造力和动手能力。</p><h2>手工项目</h2><ul><li>彩绘陶艺</li><li>创意拼贴画</li><li>手工皂制作</li></ul><h2>适合年龄</h2><p>4-12岁儿童及家长</p>', 'https://images.unsplash.com/photo-1596464716127-f2a82984de30?w=800', '亲子手工坊等你来', '与孩子一起创造美好', 'https://images.unsplash.com/photo-1596464716127-f2a82984de30?w=400', 0, '2026-07-18 14:00:00', '2026-07-18 17:00:00', 234, 2, '2026-06-01 11:00:00'),

('年终总结暨答谢晚宴', 'annual-gala-2026', '回顾精彩一年，共迎美好未来', '<h2>晚宴流程</h2><p>18:00 签到入场<br>18:30 年度回顾视频<br>19:00 领导致辞<br>19:30 晚宴开始<br>20:30 抽奖环节<br>21:30 活动结束</p><h2>着装要求</h2><p>正装出席</p>', 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=800', '年终答谢晚宴诚邀莅临', '感恩相伴，共创未来', 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=400', 1, '2026-12-28 18:00:00', '2026-12-28 22:00:00', 456, 1, '2026-11-01 10:00:00');

-- ========================================
-- 示例轮播图数据
-- ========================================

INSERT INTO activity_banners (activity_id, image_url, link_url, sort_order, status) VALUES
(1, 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1200', '', 1, 1),
(1, 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=1200', '', 2, 1),
(2, 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=1200', '', 1, 1),
(2, 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?w=1200', '', 2, 1),
(3, 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=1200', '', 1, 1),
(3, 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=1200', '', 2, 1),
(4, 'https://images.unsplash.com/photo-1596464716127-f2a82984de30?w=1200', '', 1, 1),
(4, 'https://images.unsplash.com/photo-1560421683-6856ea585c78?w=1200', '', 2, 1),
(5, 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=1200', '', 1, 1),
(5, 'https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?w=1200', '', 2, 1);

-- ========================================
-- 示例套餐数据
-- ========================================

INSERT INTO packages (activity_id, name, description, payment_type, fixed_amount, min_amount, max_amount, stock, sold_count, sort_order, status) VALUES
-- 技术大会套餐
(1, '标准票', '含参会资格、会议资料、午餐', 'fixed', 299.00, 0, 0, 200, 86, 1, 1),
(1, 'VIP票', '含标准票权益 + 前排座位 + 嘉宾交流晚宴', 'fixed', 599.00, 0, 0, 50, 23, 2, 1),

-- 户外徒步套餐
(2, '成人票', '含活动保险、导游服务、纪念徽章', 'fixed', 128.00, 0, 0, 100, 45, 1, 1),
(2, '亲子票', '1大1小，含活动保险、导游服务、亲子纪念品', 'fixed', 198.00, 0, 0, 50, 18, 2, 1),

-- 职场训练营套餐
(3, '基础班', '3天集训课程', 'fixed', 1299.00, 0, 0, 60, 32, 1, 1),
(3, '进阶班', '3天集训 + 1对1职业规划咨询', 'fixed', 2599.00, 0, 0, 30, 12, 2, 1),

-- 亲子手工坊套餐
(4, '单次体验', '任选一个手工项目', 'custom', 0, 68.00, 168.00, -1, 15, 1, 1),

-- 年终晚宴套餐
(5, '免费入场', '公司员工及特邀嘉宾', 'free', 0, 0, 0, -1, 120, 1, 1);

-- ========================================
-- 示例表单字段数据
-- ========================================

-- 技术大会标准票表单
INSERT INTO form_fields (package_id, field_name, field_label, field_type, field_options, validation_rules, placeholder, is_required, sort_order) VALUES
(1, 'name', '姓名', 'text', NULL, '{"minLength": 2, "maxLength": 20}', '请输入您的真实姓名', 1, 1),
(1, 'phone', '手机号', 'phone', NULL, '{"pattern": "^1[3-9]\\d{9}$"}', '请输入11位手机号', 1, 2),
(1, 'email', '邮箱', 'email', NULL, '{"pattern": "^[^@]+@[^@]+\\.[^@]+$"}', '请输入您的邮箱', 1, 3),
(1, 'company', '公司名称', 'text', NULL, '{"maxLength": 50}', '请输入公司名称', 0, 4),
(1, 'position', '职位', 'text', NULL, '{"maxLength": 30}', '请输入您的职位', 0, 5),
(1, 'tech_direction', '技术方向', 'select', '["前端开发", "后端开发", "移动开发", "大数据", "人工智能", "运维/DevOps", "其他"]', NULL, '请选择您的技术方向', 1, 6);

-- 技术大会VIP票表单
INSERT INTO form_fields (package_id, field_name, field_label, field_type, field_options, validation_rules, placeholder, is_required, sort_order) VALUES
(2, 'name', '姓名', 'text', NULL, '{"minLength": 2, "maxLength": 20}', '请输入您的真实姓名', 1, 1),
(2, 'phone', '手机号', 'phone', NULL, '{"pattern": "^1[3-9]\\d{9}$"}', '请输入11位手机号', 1, 2),
(2, 'email', '邮箱', 'email', NULL, NULL, '请输入您的邮箱', 1, 3),
(2, 'company', '公司名称', 'text', NULL, NULL, '请输入公司名称', 1, 4),
(2, 'position', '职位', 'text', NULL, NULL, '请输入您的职位', 1, 5),
(2, 'dietary', '饮食偏好', 'radio', '["正常", "素食", "清真"]', NULL, NULL, 1, 6);

-- 户外徒步成人票表单
INSERT INTO form_fields (package_id, field_name, field_label, field_type, field_options, validation_rules, placeholder, is_required, sort_order) VALUES
(3, 'name', '姓名', 'text', NULL, NULL, '请输入真实姓名', 1, 1),
(3, 'phone', '手机号', 'phone', NULL, NULL, '请输入手机号', 1, 2),
(3, 'id_card', '身份证号', 'text', NULL, '{"pattern": "^\\d{17}[\\dXx]$"}', '用于购买保险', 1, 3),
(3, 'emergency_contact', '紧急联系人', 'text', NULL, NULL, '紧急联系人姓名', 1, 4),
(3, 'emergency_phone', '紧急联系电话', 'phone', NULL, NULL, '紧急联系人电话', 1, 5);

-- 亲子手工坊表单
INSERT INTO form_fields (package_id, field_name, field_label, field_type, field_options, validation_rules, placeholder, is_required, sort_order) VALUES
(7, 'parent_name', '家长姓名', 'text', NULL, NULL, '请输入家长姓名', 1, 1),
(7, 'phone', '联系电话', 'phone', NULL, NULL, '请输入手机号', 1, 2),
(7, 'child_name', '孩子姓名', 'text', NULL, NULL, '请输入孩子姓名', 1, 3),
(7, 'child_age', '孩子年龄', 'number', NULL, '{"min": 4, "max": 12}', '4-12岁', 1, 4),
(7, 'project', '选择项目', 'checkbox', '["彩绘陶艺", "创意拼贴画", "手工皂制作"]', NULL, NULL, 1, 5);

-- 年终晚宴免费入场表单
INSERT INTO form_fields (package_id, field_name, field_label, field_type, field_options, validation_rules, placeholder, is_required, sort_order) VALUES
(8, 'name', '姓名', 'text', NULL, '{"minLength": 2, "maxLength": 20}', '请输入您的真实姓名', 1, 1),
(8, 'phone', '手机号', 'phone', NULL, NULL, '请输入11位手机号', 1, 2),
(8, 'company', '公司/部门', 'text', NULL, NULL, '请输入公司或部门名称', 0, 3),
(8, 'dietary', '饮食偏好', 'radio', '["正常", "素食", "清真"]', NULL, NULL, 1, 4);

-- ========================================
-- 示例报名记录数据
-- ========================================

INSERT INTO registrations (activity_id, package_id, order_no, form_data, amount, payment_status, wechat_transaction_id, paid_at, ip_address, created_at) VALUES
-- 技术大会报名
(1, 1, 'REG202402150001', '{"name": "张三", "phone": "13800138001", "email": "zhangsan@example.com", "company": "科技有限公司", "position": "前端工程师", "tech_direction": "前端开发"}', 299.00, 'paid', 'wx202402150001', datetime('now', '-5 days'), '192.168.1.100', datetime('now', '-5 days')),
(1, 1, 'REG202402150002', '{"name": "李四", "phone": "13800138002", "email": "lisi@example.com", "company": "互联网集团", "position": "后端工程师", "tech_direction": "后端开发"}', 299.00, 'paid', 'wx202402150002', datetime('now', '-4 days'), '192.168.1.101', datetime('now', '-4 days')),
(1, 2, 'REG202402150003', '{"name": "王五", "phone": "13800138003", "email": "wangwu@example.com", "company": "创新科技", "position": "技术总监", "dietary": "正常"}', 599.00, 'paid', 'wx202402150003', datetime('now', '-3 days'), '192.168.1.102', datetime('now', '-3 days')),
(1, 1, 'REG202402150004', '{"name": "赵六", "phone": "13800138004", "email": "zhaoliu@example.com", "company": "数字科技", "position": "架构师", "tech_direction": "大数据"}', 299.00, 'pending', NULL, NULL, '192.168.1.103', datetime('now', '-2 days')),

-- 户外徒步报名
(2, 3, 'REG202402150005', '{"name": "陈七", "phone": "13800138005", "id_card": "440101199001011234", "emergency_contact": "陈母", "emergency_phone": "13800138006"}', 128.00, 'paid', 'wx202402150005', datetime('now', '-3 days'), '192.168.1.104', datetime('now', '-3 days')),
(2, 4, 'REG202402150006', '{"name": "周八", "phone": "13800138007", "id_card": "440101198501015678", "emergency_contact": "周父", "emergency_phone": "13800138008"}', 198.00, 'paid', 'wx202402150006', datetime('now', '-2 days'), '192.168.1.105', datetime('now', '-2 days')),
(2, 3, 'REG202402150007', '{"name": "吴九", "phone": "13800138009", "id_card": "440101199201019012", "emergency_contact": "吴妻", "emergency_phone": "13800138010"}', 128.00, 'refunded', 'wx202402150007', datetime('now', '-4 days'), '192.168.1.106', datetime('now', '-4 days')),

-- 职场训练营报名
(3, 5, 'REG202402150008', '{"name": "郑十", "phone": "13800138011", "email": "zhengshi@example.com"}', 1299.00, 'paid', 'wx202402150008', datetime('now', '-2 days'), '192.168.1.107', datetime('now', '-2 days')),
(3, 6, 'REG202402150009', '{"name": "孙一", "phone": "13800138012", "email": "sunyi@example.com"}', 2599.00, 'paid', 'wx202402150009', datetime('now', '-1 days'), '192.168.1.108', datetime('now', '-1 days')),
(3, 5, 'REG202402150010', '{"name": "钱二", "phone": "13800138013", "email": "qianer@example.com"}', 1299.00, 'cancelled', NULL, NULL, '192.168.1.109', datetime('now', '-1 days')),

-- 亲子手工坊报名
(4, 7, 'REG202402150011', '{"parent_name": "刘三", "phone": "13800138014", "child_name": "刘小三", "child_age": 6, "project": ["彩绘陶艺"]}', 88.00, 'paid', 'wx202402150011', datetime('now', '-1 days'), '192.168.1.110', datetime('now', '-1 days')),
(4, 7, 'REG202402150012', '{"parent_name": "杨四", "phone": "13800138015", "child_name": "杨小四", "child_age": 8, "project": ["创意拼贴画", "手工皂制作"]}', 128.00, 'pending', NULL, NULL, '192.168.1.111', datetime('now')),

-- 年终晚宴报名（含完整报名信息：姓名、手机、公司/部门、饮食偏好）
(5, 8, 'REG202402150013', '{"name": "林芳", "phone": "13800138020", "company": "总部行政部", "dietary": "正常"}', 0.00, 'paid', NULL, datetime('now', '-35 days'), '192.168.1.112', datetime('now', '-35 days')),
(5, 8, 'REG202402150014', '{"name": "黄明", "phone": "13800138021", "company": "技术研发中心", "dietary": "素食"}', 0.00, 'paid', NULL, datetime('now', '-34 days'), '192.168.1.113', datetime('now', '-34 days')),
(5, 8, 'REG202402150015', '{"name": "周敏", "phone": "13800138022", "company": "市场部", "dietary": "正常"}', 0.00, 'paid', NULL, datetime('now', '-33 days'), '192.168.1.114', datetime('now', '-33 days'));

-- ========================================
-- 示例登录日志数据
-- ========================================

INSERT INTO login_logs (admin_id, ip_address, user_agent, device_info, login_status, created_at) VALUES
(1, '192.168.1.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 1, datetime('now', '-7 days')),
(1, '192.168.1.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 1, datetime('now', '-5 days')),
(2, '192.168.1.2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36', 'Windows Chrome', 1, datetime('now', '-4 days')),
(1, '192.168.1.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 1, datetime('now', '-3 days')),
(3, '192.168.1.3', 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)', 'iOS Safari', 1, datetime('now', '-3 days')),
(2, '192.168.1.2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36', 'Windows Chrome', 1, datetime('now', '-2 days')),
(1, '192.168.1.100', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 0, datetime('now', '-1 days')),
(1, '192.168.1.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 1, datetime('now', '-1 days')),
(2, '192.168.1.2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36', 'Windows Chrome', 1, datetime('now')),
(1, '192.168.1.1', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36', 'macOS Chrome', 1, datetime('now'));

-- ========================================
-- 微信配置初始化（空配置）
-- ========================================

INSERT INTO wechat_config (app_id, mch_id, status) VALUES ('', '', 0);

-- ========================================
-- 系统配置初始化
-- ========================================

INSERT INTO system_config (config_key, config_value, config_type, description) VALUES
('site_name', '活动报名系统', 'string', '站点名称'),
('site_logo', '', 'string', '站点Logo'),
('upload_max_size', '10485760', 'number', '上传文件最大大小(字节)'),
('allowed_extensions', 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx', 'string', '允许上传的文件扩展名');
