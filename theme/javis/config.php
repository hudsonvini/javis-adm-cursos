<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Javis Game Academy theme config.
 *
 * Child theme of Boost. Layouts, templates and renderers are inherited from the
 * Boost parent; this theme only injects the Javis brand SCSS (pre/post) and fonts.
 *
 * @package    theme_javis
 * @copyright  2026 Javis Game Academy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$THEME->name = 'javis';

// No custom sheets: all styling flows through the SCSS callbacks below.
$THEME->sheets = [];
$THEME->editor_sheets = [];

// Inherit every layout (drawers.php, login.php, ...) from Boost by leaving
// $THEME->layouts undefined. We do not override markup at this stage.
$THEME->parents = ['boost'];

$THEME->enable_dock = false;
$THEME->extrascsscallback = 'theme_javis_get_extra_scss';
$THEME->prescsscallback = 'theme_javis_get_pre_scss';
$THEME->precompiledcsscallback = 'theme_javis_get_precompiled_css';
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';

$THEME->scss = function($theme) {
    return theme_javis_get_main_scss_content($theme);
};

$THEME->usefallback = true;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;

// Boost themes do not need their activity titles displayed in the header.
$THEME->activityheaderconfig = [
    'notitle' => true,
];
