<?php
// Javis — adiciona o bloco "Tutorados" (mentees) ao Dashboard padrão (dev). Idempotente.
// Uso: server/php/php.exe javis-add-mentees-block.php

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
require_once($CFG->libdir . '/blocklib.php');

$systemcontext = context_system::instance();

// Usa um bloco já existente do dashboard padrão como referência de subpage/region.
$sample = $DB->get_record_sql(
    "SELECT * FROM {block_instances}
      WHERE pagetypepattern = ? AND parentcontextid = ?
      ORDER BY id ASC",
    ['my-index', $systemcontext->id],
    IGNORE_MULTIPLE
);
if (!$sample) {
    fwrite(STDERR, "Nenhum bloco do dashboard padrão encontrado como referência.\n");
    exit(1);
}

$conditions = [
    'blockname'       => 'mentees',
    'parentcontextid' => $systemcontext->id,
    'pagetypepattern' => 'my-index',
    'subpagepattern'  => $sample->subpagepattern,
];
if ($DB->record_exists('block_instances', $conditions)) {
    echo "= Bloco Tutorados já existe no Dashboard padrão.\n";
} else {
    $bi = new stdClass();
    $bi->blockname        = 'mentees';
    $bi->parentcontextid  = $systemcontext->id;
    $bi->showinsubcontexts = 0;
    $bi->requiredbytheme  = 0;
    $bi->pagetypepattern  = 'my-index';
    $bi->subpagepattern   = $sample->subpagepattern;
    $bi->defaultregion    = $sample->defaultregion;
    $bi->defaultweight    = 0;
    $bi->configdata       = '';
    $bi->timecreated      = time();
    $bi->timemodified     = time();
    $biid = $DB->insert_record('block_instances', $bi);
    context_block::instance($biid); // cria o contexto do bloco
    echo "+ Bloco Tutorados adicionado ao Dashboard padrão (região {$sample->defaultregion}).\n";
}

purge_all_caches();
echo "OK\n";
