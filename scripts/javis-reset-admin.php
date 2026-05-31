<?php
// Javis — reseta a senha do administrador principal (dev). NÃO altera o core.
// Uso: JAVIS_ADMIN_PASS="suaSenha" php scripts/javis-reset-admin.php
// Sem a variável de ambiente, usa o placeholder 'CHANGE_ME'.

define('CLI_SCRIPT', true);

$candidates = [
    __DIR__ . '/server/moodle/config.php',
    __DIR__ . '/config.php',
    __DIR__ . '/../config.php',
];
$configfile = null;
foreach ($candidates as $c) { if (is_file($c)) { $configfile = $c; break; } }
if (!$configfile) { fwrite(STDERR, "config.php não encontrado.\n"); exit(1); }
require($configfile);

global $CFG, $DB;
require_once($CFG->libdir . '/moodlelib.php');

$newpass = getenv('JAVIS_ADMIN_PASS') ?: 'CHANGE_ME';

$admin = get_admin();
if (!$admin) {
    $ids = array_filter(array_map('intval', explode(',', (string)$CFG->siteadmins)));
    if ($ids) { $admin = $DB->get_record('user', ['id' => reset($ids)]); }
}
if (!$admin) { fwrite(STDERR, "Nenhum administrador encontrado.\n"); exit(1); }

update_internal_user_password($admin, $newpass);
$DB->set_field('user', 'suspended', 0, ['id' => $admin->id]);
$DB->set_field('user', 'confirmed', 1, ['id' => $admin->id]);
$DB->set_field('user', 'auth', 'manual', ['id' => $admin->id]);
if (function_exists('login_unlock_account')) { login_unlock_account($admin); }
unset_user_preference('login_lockout', $admin);
unset_user_preference('login_failed_count_since_success', $admin);

echo "Administrador: " . $admin->username . "\n";
echo "Nova senha:    " . $newpass . "\n";
