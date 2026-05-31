<?php
// Javis — usuários de demonstração para validar o fluxo responsável↔filho (dev).
// Idempotente. NÃO altera o core. Uso: server/php/php.exe javis-demo-users.php
//
// Cria: 1 professor, 1 aluno (filho), 1 responsável (pai). Matricula o professor
// e o aluno na turma ROB-2026.1 e atribui o papel "Responsável" ao pai no contexto
// do filho. Senha via env JAVIS_DEMO_PASS (sem ela, usa o placeholder 'CHANGE_ME').
// Uso: JAVIS_DEMO_PASS="suaSenha" php scripts/javis-demo-users.php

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
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->libdir . '/enrollib.php');

$USER = get_admin();

function out($s) { echo $s . "\n"; }

function javis_user($username, $first, $last, $email, $pass) {
    global $DB, $CFG;
    $u = $DB->get_record('user', ['username' => $username]);
    if ($u) { out("  = usuário existe: $username"); return $u; }
    $user = new stdClass();
    $user->auth        = 'manual';
    $user->confirmed   = 1;
    $user->mnethostid  = $CFG->mnet_localhost_id;
    $user->username    = $username;
    $user->firstname   = $first;
    $user->lastname    = $last;
    $user->email       = $email;
    $user->lang        = 'pt_br';
    $id = user_create_user($user, false, false);
    $u = $DB->get_record('user', ['id' => $id]);
    update_internal_user_password($u, $pass);
    out("  + usuário criado: $username");
    return $u;
}

out("================ JAVIS — Usuários demo ================");
$pass = getenv('JAVIS_DEMO_PASS') ?: 'CHANGE_ME';

out("\n[1] Usuários");
$prof  = javis_user('prof.land1n', 'Land1n',  'Instrutor', 'land1n@javis.local', $pass);
$filho = javis_user('aluno.lucas', 'Lucas',   'Silva',     'lucas@javis.local',  $pass);
$pai   = javis_user('resp.marcos', 'Marcos',  'Silva',     'marcos@javis.local', $pass);

out("\n[2] Matrícula na turma ROB-2026.1");
$course = $DB->get_record('course', ['shortname' => 'ROB-2026.1']);
if (!$course) { fwrite(STDERR, "Curso ROB-2026.1 não encontrado (rode javis-provision.php).\n"); exit(1); }
$manual = enrol_get_plugin('manual');
$instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual']);
$studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
$teacherroleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
$manual->enrol_user($instance, $prof->id,  $teacherroleid);
$manual->enrol_user($instance, $filho->id, $studentroleid);
out("  > Land1n como Professor; Lucas como Estudante");

out("\n[3] Vínculo responsável↔filho (papel no contexto do usuário-filho)");
$respid = $DB->get_field('role', 'id', ['shortname' => 'responsavel']);
$childcontext = context_user::instance($filho->id);
role_assign($respid, $pai->id, $childcontext->id);
out("  > Marcos (resp.marcos) é Responsável por Lucas (aluno.lucas)");

out("\n[4] Limpando caches…");
purge_all_caches();

out("\n================ Concluído ================");
out("Professor:           prof.land1n  / $pass");
out("Aluno (filho):       aluno.lucas  / $pass");
out("Responsável (pai):   resp.marcos  / $pass");
