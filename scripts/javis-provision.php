<?php
// Javis Game Academy — provisionamento da estrutura acadêmica (Fase 2).
//
// Script CLI IDEMPOTENTE: verifica existência antes de criar, então pode ser
// executado várias vezes sem duplicar. Reproduzível de dev para produção.
//
// Uso:  server/php/php.exe javis-provision.php
//
// Provisiona: 4 categorias (trilhas) + 1 curso-turma exemplo cada,
// campos de perfil (aluno/professor), papel "Responsável" (CONTEXT_USER) e
// self-enrolment com chave por turma. NÃO altera o core.

define('CLI_SCRIPT', true);

// Localiza o config.php do Moodle a partir da posição deste script.
$candidates = [
    __DIR__ . '/server/moodle/config.php',
    __DIR__ . '/config.php',
    __DIR__ . '/../config.php',
];
$configfile = null;
foreach ($candidates as $c) {
    if (is_file($c)) { $configfile = $c; break; }
}
if (!$configfile) {
    fwrite(STDERR, "config.php do Moodle não encontrado.\n");
    exit(1);
}
require($configfile);

global $CFG, $DB;
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->libdir . '/enrollib.php');

// Roda como administrador para evitar problemas de contexto/permissão.
$USER = get_admin();

function out($s) { echo $s . "\n"; }

out("================ JAVIS — Provisionamento Fase 2 ================");

// ---------------------------------------------------------------------------
// 1. CATEGORIAS (trilhas)
// ---------------------------------------------------------------------------
out("\n[1] Categorias (trilhas)");
$trilhas = [
    'javis-robotica'       => 'Robótica',
    'javis-atleta-digital' => 'Atleta Digital',
    'javis-front-end'      => 'Front-End',
    'javis-motion-design'  => 'Motion Design',
];
$catids = [];
foreach ($trilhas as $idnumber => $name) {
    $existing = $DB->get_record('course_categories', ['idnumber' => $idnumber]);
    if ($existing) {
        $catids[$idnumber] = $existing->id;
        out("  = existe:  $name");
    } else {
        $cat = core_course_category::create((object)[
            'name'              => $name,
            'idnumber'          => $idnumber,
            'description'       => 'Trilha acadêmica ' . $name . ' — Javis Game Academy.',
            'descriptionformat' => FORMAT_HTML,
            'visible'           => 1,
        ]);
        $catids[$idnumber] = $cat->id;
        out("  + criada:  $name");
    }
}

// ---------------------------------------------------------------------------
// 2. CURSOS-TURMA (1 exemplo por trilha) + self-enrolment com chave
// ---------------------------------------------------------------------------
out("\n[2] Cursos-turma (exemplo 2026.1) + matrícula");
$studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
$selfplugin = enrol_get_plugin('self');
$manualplugin = enrol_get_plugin('manual');

$turmas = [
    'javis-robotica'       => ['Robótica — Turma 2026.1',       'ROB-2026.1'],
    'javis-atleta-digital' => ['Atleta Digital — Turma 2026.1', 'ATD-2026.1'],
    'javis-front-end'      => ['Front-End — Turma 2026.1',       'FE-2026.1'],
    'javis-motion-design'  => ['Motion Design — Turma 2026.1',   'MD-2026.1'],
];
foreach ($turmas as $catidn => [$fullname, $shortname]) {
    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if (!$course) {
        $course = create_course((object)[
            'fullname'      => $fullname,
            'shortname'     => $shortname,
            'idnumber'      => $shortname,
            'category'      => $catids[$catidn],
            'summary'       => '',
            'summaryformat' => FORMAT_HTML,
            'format'        => 'topics',
            'numsections'   => 8,
            'startdate'     => time(),
            'visible'       => 1,
        ]);
        out("  + curso criado:  $fullname");
    } else {
        out("  = curso existe:  $fullname");
    }

    // Inspeciona instâncias de matrícula existentes (create_course já cria manual e self).
    $hasmanual = false;
    $selfinstance = null;
    foreach (enrol_get_instances($course->id, false) as $inst) {
        if ($inst->enrol === 'manual') { $hasmanual = true; }
        if ($inst->enrol === 'self')   { $selfinstance = $inst; }
    }
    if (!$hasmanual && $manualplugin) {
        $manualplugin->add_instance($course);
        out("      + matrícula manual habilitada");
    }

    // Self-enrolment com chave (aluno adulto entra com a chave da turma).
    // A instância criada pelo create_course vem desabilitada e sem chave — configuramos.
    $key = strtoupper(str_replace(['-', '.'], '', $shortname)); // ex.: ROB20261
    if ($selfinstance) {
        $needsupdate = ((int)$selfinstance->status !== 0)
            || ((string)$selfinstance->password !== $key)
            || empty($selfinstance->customint6)
            || empty($selfinstance->roleid);
        if ($needsupdate) {
            $selfinstance->status     = 0;               // ENROL_INSTANCE_ENABLED
            $selfinstance->password   = $key;            // chave de inscrição
            $selfinstance->customint6 = 1;               // permite novas inscrições
            if (empty($selfinstance->roleid)) { $selfinstance->roleid = $studentroleid; }
            $DB->update_record('enrol', $selfinstance);
            out("      ~ autoinscrição configurada — chave: $key");
        } else {
            out("      = autoinscrição já configurada — chave: $key");
        }
    } else if ($selfplugin) {
        $selfplugin->add_instance($course, [
            'status'     => 0,
            'roleid'     => $studentroleid,
            'password'   => $key,
            'customint6' => 1,
        ]);
        out("      + autoinscrição criada — chave: $key");
    }
}

// ---------------------------------------------------------------------------
// 3. CAMPOS DE PERFIL PERSONALIZADOS
// ---------------------------------------------------------------------------
out("\n[3] Campos de perfil personalizados");

function javis_profile_category($name) {
    global $DB;
    $cat = $DB->get_record('user_info_category', ['name' => $name]);
    if ($cat) { return $cat->id; }
    $max = (int)$DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_category}');
    return $DB->insert_record('user_info_category', (object)['name' => $name, 'sortorder' => $max + 1]);
}

function javis_profile_field($shortname, $name, $datatype, $categoryid, $opts = []) {
    global $DB;
    if ($DB->record_exists('user_info_field', ['shortname' => $shortname])) {
        out("    = campo existe:  $name");
        return false;
    }
    $max = (int)$DB->get_field_sql('SELECT MAX(sortorder) FROM {user_info_field} WHERE categoryid = ?', [$categoryid]);
    $DB->insert_record('user_info_field', (object)[
        'shortname'         => $shortname,
        'name'              => $name,
        'datatype'          => $datatype,
        'description'       => '',
        'descriptionformat' => FORMAT_HTML,
        'categoryid'        => $categoryid,
        'sortorder'         => $max + 1,
        'required'          => $opts['required']  ?? 0,
        'locked'            => 0,
        'visible'           => $opts['visible']   ?? 2,   // 2 = visível a todos, 1 = privado
        'forceunique'       => 0,
        'signup'            => $opts['signup']    ?? 0,
        'defaultdata'       => $opts['defaultdata'] ?? '',
        'defaultdataformat' => 0,
        'param1'            => $opts['param1'] ?? null,
        'param2'            => $opts['param2'] ?? null,
        'param3'            => $opts['param3'] ?? null,
        'param4'            => $opts['param4'] ?? null,
        'param5'            => $opts['param5'] ?? null,
    ]);
    out("    + campo criado:  $name");
    return true;
}

// Categoria de perfil: Aluno.
$catAluno = javis_profile_category('Dados do Aluno (Javis)');
javis_profile_field('javis_nascimento', 'Data de nascimento', 'datetime', $catAluno,
    ['visible' => 1, 'param1' => 1950, 'param2' => 2025, 'param3' => 0]);
javis_profile_field('javis_resp_nome', 'Nome do responsável', 'text', $catAluno,
    ['visible' => 1, 'param1' => 30, 'param2' => 255]);
javis_profile_field('javis_resp_contato', 'Contato do responsável', 'text', $catAluno,
    ['visible' => 1, 'param1' => 30, 'param2' => 255]);
javis_profile_field('javis_trilha', 'Trilha de interesse', 'menu', $catAluno,
    ['visible' => 2, 'param1' => "Robótica\nAtleta Digital\nFront-End\nMotion Design"]);

// Categoria de perfil: Professor.
$catProf = javis_profile_category('Dados do Professor (Javis)');
javis_profile_field('javis_gamertag', 'Gamertag', 'text', $catProf,
    ['visible' => 2, 'param1' => 30, 'param2' => 100]);
javis_profile_field('javis_jogos', 'Jogos / especialidade', 'text', $catProf,
    ['visible' => 2, 'param1' => 30, 'param2' => 255]);
javis_profile_field('javis_area', 'Área de atuação', 'menu', $catProf,
    ['visible' => 2, 'param1' => "Robótica\ne-Sports\nFront-End\nMotion Design\nDesign"]);
javis_profile_field('javis_bio', 'Bio do professor', 'textarea', $catProf,
    ['visible' => 2, 'param1' => 40, 'param2' => 8]);

// ---------------------------------------------------------------------------
// 4. PAPEL "RESPONSÁVEL" (CONTEXT_USER) + capacidades
// ---------------------------------------------------------------------------
out("\n[4] Papel Responsável");
$role = $DB->get_record('role', ['shortname' => 'responsavel']);
if (!$role) {
    $roleid = create_role(
        'Responsável',
        'responsavel',
        'Pai, mãe ou responsável que acompanha o progresso, notas e atividades do(s) filho(s).',
        '' // sem archetype (padrão para papel de mentor/pai)
    );
    set_role_contextlevels($roleid, [CONTEXT_USER]);
    out("  + papel criado (id $roleid), atribuível no contexto de usuário");
} else {
    $roleid = $role->id;
    set_role_contextlevels($roleid, [CONTEXT_USER]);
    out("  = papel já existe (id $roleid)");
}
$syscontext = context_system::instance();
$caps = [
    'moodle/user:viewdetails',
    'moodle/user:viewalldetails',
    'moodle/user:viewuseractivitiesreport',
    'moodle/user:readuserblogs',
    'moodle/user:readuserposts',
    'block/mentees:myaddinstance',
    'block/mentees:addinstance',
];
$capcount = 0;
foreach ($caps as $cap) {
    if (get_capability_info($cap)) {
        assign_capability($cap, CAP_ALLOW, $roleid, $syscontext->id, true);
        $capcount++;
    } else {
        out("    ! capacidade ausente (ignorada): $cap");
    }
}
out("  > $capcount capacidades atribuídas (Allow)");

// ---------------------------------------------------------------------------
// Final
// ---------------------------------------------------------------------------
out("\n[5] Limpando caches…");
purge_all_caches();

out("\n================ Provisionamento concluído ================");
out("Pendência manual (2 cliques): adicionar o bloco 'Mentees' ao Dashboard padrão");
out("em Administração do site > Aparência > Painel padrão, para os responsáveis.");
