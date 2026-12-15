<?php
declare(strict_types=1);
spl_autoload_register(static function (string $class): void {
    $prefix = 'Contexis\\WpGitHubUpdater\\';
    if (str_starts_with($class, $prefix)) require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
});
$hooks = []; $allowed = true; $nonce = ''; $updates = (object) ['response' => []];
function add_filter($name, $callback, ...$args) { global $hooks; $hooks[$name] = $callback; }
function add_action($name, $callback, ...$args) { global $hooks; $hooks[$name] = $callback; }
function register_activation_hook(...$args) {}
function current_user_can($capability) { global $allowed; return $allowed; }
function check_admin_referer($action) { global $nonce; $nonce = $action; }
function wp_die($message) { throw new RuntimeException('denied'); }
function delete_transient($key) {}
function delete_site_transient($key) {}
function wp_update_plugins() {}
function get_site_transient($key) { global $updates; return $updates; }
function wp_safe_redirect($url) { throw new RuntimeException('redirect:' . $url); }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg($args, $value = null, $url = null) { if (is_string($args)) { $args = [$args => $value]; } else { $url = $value; } return $url . '?' . http_build_query($args); }
function wp_nonce_url($url, $action) { return $url . '&_wpnonce=nonce'; }
function esc_url($text) { return htmlspecialchars($text, ENT_QUOTES); }
function esc_html__($text) { return htmlspecialchars($text, ENT_QUOTES); }
function __($text) { return $text; }
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES); }
function sanitize_text_field($text) { return $text; }
function sanitize_key($text) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($text)); }
function wp_unslash($text) { return stripslashes($text); }
function expectValue($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$plugin = new Contexis\WpGitHubUpdater\PluginMetadata('/plugins/example/example.php', 'example/example.php', 'example', 'example', ['Name' => 'Example', 'Version' => '1.0.0']);
$repo = new Contexis\WpGitHubUpdater\GitHubRepository('owner', 'example');
$provider = new Contexis\WpGitHubUpdater\GitHubReleaseProvider($repo, '1.0.0');
$updater = new Contexis\WpGitHubUpdater\WordPressPluginUpdater($plugin, $repo, $provider);
$updater->registerHooks();
expectValue(isset($hooks['admin_post_wp_github_updater_check_example']), 'missing admin callback');
expectValue(isset($hooks['rest_api_init']), 'existing REST route must remain');
$link = $updater->actionLinks([])['check_updates'];
expectValue(str_contains($link, 'admin-post.php') && str_contains($link, '_wpnonce=nonce'), 'link is not nonce-protected admin callback');
$allowed = false;
try { $updater->handleManualCheck(); throw new RuntimeException('missing capability check'); } catch (RuntimeException $e) { expectValue($e->getMessage() === 'denied', 'unexpected error'); }
$allowed = true;
foreach ([false, true] as $available) {
    $updates = (object) ['response' => $available ? ['example/example.php' => (object) ['new_version' => '1.1.0']] : []];
    try { $updater->handleManualCheck(); } catch (RuntimeException $e) {
        expectValue(str_contains($e->getMessage(), 'wp_github_updater_result=' . ($available ? 'available' : 'current')), 'incorrect redirect');
    }
    expectValue($nonce === 'wp_github_updater_check_example', 'wrong nonce action');
}
$pagenow = 'plugins.php'; $_GET = ['wp_github_updater_checked' => 'example', 'wp_github_updater_result' => 'available'];
ob_start(); $updater->showManualCheckNotice(); $notice = ob_get_clean();
expectValue(str_contains($notice, 'An update is available for Example.'), 'missing update notice');
$_GET['wp_github_updater_checked'] = 'other'; ob_start(); $updater->showManualCheckNotice(); expectValue(ob_get_clean() === '', 'notice leaked to another plugin');
echo "Manual update checks passed\n";
