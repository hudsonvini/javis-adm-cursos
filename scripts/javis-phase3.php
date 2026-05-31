<?php
// Javis — Fase 3: frequência (Attendance) + sessões, formulário (Feedback),
// plano de aula (Page restrita ao professor) e categoria de gradebook.
// Idempotente. NÃO altera o core. Uso: server/php/php.exe javis-phase3.php
// Provisiona na turma ROB-2026.1.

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
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/grade/grade_category.php');

$USER = get_admin();

function out($s) { echo $s . "\n"; }

$course = $DB->get_record('course', ['shortname' => 'ROB-2026.1'], '*', MUST_EXIST);

/**
 * Cria uma atividade no curso de forma idempotente (por modname + name na seção 0).
 */
function javis_add_module($course, $modname, $fields) {
    global $DB;
    $module = $DB->get_record('modules', ['name' => $modname], '*', MUST_EXIST);
    $existing = $DB->get_record_sql(
        "SELECT cm.id AS cmid, cm.instance
           FROM {course_modules} cm
           JOIN {{$modname}} m ON m.id = cm.instance
          WHERE cm.course = ? AND cm.module = ? AND m.name = ?",
        [$course->id, $module->id, $fields['name']]
    );
    if ($existing) {
        return ['existed' => true, 'cmid' => $existing->cmid, 'instance' => $existing->instance];
    }

    $mi = new stdClass();
    $mi->modulename = $modname;
    $mi->module = $module->id;
    $mi->course = $course->id;
    $mi->section = 0;
    $mi->visible = 1;
    $mi->visibleoncoursepage = 1;
    $mi->cmidnumber = '';
    $mi->groupmode = 0;
    $mi->groupingid = 0;
    $mi->availability = null;
    $mi->completion = 0;
    $mi->completionview = 0;
    $mi->completionexpected = 0;
    $mi->showdescription = 0;
    $mi->introformat = FORMAT_HTML;
    foreach ($fields as $k => $v) { $mi->$k = $v; }
    $mi = add_moduleinfo($mi, $course);
    return ['existed' => false, 'cmid' => $mi->coursemodule, 'instance' => $mi->instance];
}

out("================ JAVIS — Fase 3 (turma ROB-2026.1) ================");

// ---------------------------------------------------------------------------
// 1. ATTENDANCE (frequência) + 3 sessões semanais
// ---------------------------------------------------------------------------
out("\n[1] Frequência (Attendance)");
try {
    $r = javis_add_module($course, 'attendance', [
        'name'  => 'Frequência',
        'intro' => 'Registro de presença das aulas de Robótica.',
        'grade' => 100,
    ]);
    out($r['existed'] ? "  = atividade já existe" : "  + atividade criada (cmid {$r['cmid']})");
    $sessoesexistentes = $DB->count_records('attendance_sessions', ['attendanceid' => $r['instance']]);
    if ($sessoesexistentes == 0) {
        $base = make_timestamp(2026, 6, 1, 19, 0); // 01/06/2026 19h
        for ($i = 0; $i < 3; $i++) {
            $sess = new stdClass();
            $sess->attendanceid     = $r['instance'];
            $sess->groupid          = 0;
            $sess->sessdate         = $base + ($i * 7 * 86400); // semanal
            $sess->duration         = 7200; // 2h
            $sess->description      = 'Aula ' . ($i + 1);
            $sess->descriptionformat = FORMAT_HTML;
            $sess->timemodified     = time();
            $sess->statusset        = 0;
            $sess->calendarevent    = 0;
            $sess->lasttakenby      = 0;
            $DB->insert_record('attendance_sessions', $sess);
        }
        out("  + 3 sessões semanais adicionadas (a partir de 01/06/2026)");
    } else {
        out("  = $sessoesexistentes sessão(ões) já existem");
    }
} catch (Throwable $e) { out("  ! ERRO attendance: " . $e->getMessage()); }

// ---------------------------------------------------------------------------
// 2. FEEDBACK (avaliação da aula)
// ---------------------------------------------------------------------------
out("\n[2] Avaliação da aula (Feedback)");
try {
    $r = javis_add_module($course, 'feedback', [
        'name'                    => 'Avaliação da aula',
        'intro'                   => 'Formulário de avaliação e anotações da aula.',
        'anonymous'               => 2, // FEEDBACK_ANONYMOUS_NO
        'email_notification'      => 0,
        'multiple_submit'         => 1,
        'autonumbering'           => 0,
        'site_after_submit'       => '',
        'page_after_submit'       => '',
        'page_after_submitformat' => FORMAT_HTML,
        'page_after_submit_editor' => ['itemid' => 0, 'text' => '', 'format' => FORMAT_HTML],
        'publish_stats'           => 0,
        'completionsubmit'        => 0,
        'timeopen'                => 0,
        'timeclose'               => 0,
    ]);
    out($r['existed'] ? "  = atividade já existe" : "  + atividade criada (cmid {$r['cmid']})");
} catch (Throwable $e) { out("  ! ERRO feedback: " . $e->getMessage()); }

// ---------------------------------------------------------------------------
// 3. PAGE — Plano de aula (somente professor)
// ---------------------------------------------------------------------------
out("\n[3] Plano de aula (Page, restrito ao professor)");
try {
    $r = javis_add_module($course, 'page', [
        'name'              => 'Plano de aula (somente professor)',
        'intro'             => 'Material de planejamento visível apenas para professores.',
        'content'           => '<h3>Plano de aula — Robótica</h3><p>Objetivos, materiais, roteiro e avaliação da aula.</p>',
        'contentformat'     => FORMAT_HTML,
        'display'           => 5, // RESOURCELIB_DISPLAY_OPEN
        'printheading'      => 1,
        'printintro'        => 0,
        'printlastmodified' => 1,
    ]);
    out($r['existed'] ? "  = atividade já existe" : "  + atividade criada (cmid {$r['cmid']})");
    // Restringe a visualização: Estudante NÃO vê.
    // PROHIBIT (não PREVENT): o PREVENT do student seria anulado pelo ALLOW do papel
    // "usuário autenticado"; PROHIBIT nunca é sobreposto.
    $cmcontext = context_module::instance($r['cmid']);
    $studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
    assign_capability('mod/page:view', CAP_PROHIBIT, $studentroleid, $cmcontext->id, true);
    $cmcontext->mark_dirty();
    out("  > Estudante proibido de ver (mod/page:view = Proibir no contexto do módulo)");
} catch (Throwable $e) { out("  ! ERRO page: " . $e->getMessage()); }

// ---------------------------------------------------------------------------
// 4. GRADEBOOK — categoria de notas
// ---------------------------------------------------------------------------
out("\n[4] Gradebook (categoria de notas)");
try {
    $catname = 'Frequência e Avaliações';
    if (!$DB->record_exists('grade_categories', ['courseid' => $course->id, 'fullname' => $catname])) {
        $gc = new grade_category(['courseid' => $course->id, 'fullname' => $catname], false);
        $gc->insert();
        out("  + categoria criada: $catname");
    } else {
        out("  = categoria já existe: $catname");
    }
    out("  (itens de Frequência/Avaliação podem ser movidos para a categoria no Gradebook)");
} catch (Throwable $e) { out("  ! ERRO gradebook: " . $e->getMessage()); }

out("\n[5] Limpando caches…");
purge_all_caches();
out("\n================ Fase 3 concluída ================");
