# Changelog

本文件记录 Neon WordPress 主题的各版本主要变更。

版本格式遵循 [Semantic Versioning](https://semver.org/)，更新日志格式参考 [Keep a Changelog](https://keepachangelog.com/zh-CN/)。

## [1.0.1] - 2026-12-12

### 修复

- **WordPress 相册兼容性**：
  - 移除覆盖 WordPress 核心画廊布局的 `.neon-prose .wp-block-gallery { display: grid; }`，恢复 Gutenberg 新版嵌套画廊（`.has-nested-images`）的多列 `flex-wrap` 排版与间距。
  - 修复 Neon 灯箱触发器（`.neon-zoom-trigger`）与画廊 `.is-cropped` 等高裁切的冲突，使混合比例图片在相册内对齐显示且仍可正常唤起灯箱；同时移除带链接图片底部的文字链接下划线。
  - 恢复画廊单图覆盖层图注的白色高对比文字与阴影，保留整体画廊底部（`.blocks-gallery-caption`）的左侧细线编辑部风格。
  - 兼容旧版 WordPress 5.0–5.8 块相册（`ul.blocks-gallery-grid`），重置正文列表默认缩进与间距。
  - 补全经典编辑器 `[gallery]` 短代码（HTML5 模式下）的 1–9 列响应式 CSS Grid 与多列 `4:3` 统一裁切，平板与移动端自动降列折叠。
  - 同步补充 `rtl.css` 画廊图注的 RTL 镜像样式，并重新编译 `assets/css/main.min.css`。
- **多语言翻译（i18n）校准**：
  - 重新提取 `languages/neon.pot`（250 条词条，清理 4 条废弃词条），完整更新 `zh_CN`、`zh_TW`、`ja` 的 `.po`、`.mo` 与 `.l10n.php` 文件。
  - 补齐各语言包的 `Language` 头部信息，修正 `Menu`、`Month`、`%s entry`、`%d essay`、`Updated`、`Typeset with Neon`、文章结尾 `Fin`（简繁中文由「了」改为「完」）等多处翻译偏差与措辞不统一问题。

### 文档

- 新增 `Changelog.md` 版本更新日志，并更新 `Guide.md` 适用版本至 `1.0.1`。

## [1.0.0] - 2026-12-11

### 新增

- **核心视觉与排版**：日式杂志与书页留白风格的极简 WordPress 经典主题，零前端框架、零构建依赖，内置和纸米白（Washi）、纯白（Shiro）、微青道林（Asagi）三套纸色方案、深浅色平滑切换、自定义点缀色、自托管 Open Sans 字体与 RTL 排版支持。
- **阅读与列表版式**：支持「杂志随笔流」与「纯粹目录表」双首页版式、按分类独立开启卡片列表与分类封面上传、`status` 状态短记文章格式、服务端解析文章目次（TOC）及 CJK 混排字数与阅读时长统计。
- **交互与增强**：原生无障碍 `<dialog>` 图片灯箱（同时支持文内图片与指向图片的文字链接）、代码块一键复制、页眉主导航自动「更多 ▾」溢出收纳、常用图床 CDN 缩略图规则（又拍云 / 七牛云 / 阿里云 OSS / 腾讯云 COS / 自定义模板）与 Schema.org 微数据输出。
- **独立页面模板**：内置文章归档、分类索引、关于、友情链接、近况（`/now`）与宽幅页面六套页面模板。
- **国际化与文档**：支持 `en_US`、`zh_CN`、`zh_TW`、`ja` 语言包及 `wpml-config.xml`，附带完整中文后台配置说明 `Guide.md`。
