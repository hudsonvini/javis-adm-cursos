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
 * Javis Game Academy theme callbacks.
 *
 * SCSS compilation order (single concatenated document):
 *   1. pre-scss   (theme_javis_get_pre_scss)   -> @font-face + brand variables (!default)
 *   2. main scss  (theme_javis_get_main_scss_content) -> Boost preset + Bootstrap + Moodle
 *   3. extra scss (theme_javis_get_extra_scss) -> Javis post.scss (after Bootstrap)
 *
 * Brand variables are declared with `!default` so an admin-set brandcolor (prepended
 * first, without !default) still wins, while the Boost preset (appended later, also
 * with !default) never overrides them.
 *
 * @package    theme_javis
 * @copyright  2026 Javis Game Academy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the main SCSS content (reuses the Boost preset pipeline; no Bootstrap duplication).
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_javis_get_main_scss_content($theme) {
    global $CFG;

    $scss = '';
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;
    $fs = get_file_storage();
    $context = context_system::instance();

    if ($filename == 'default.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    } else if ($filename == 'plain.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');
    } else if ($filename && ($presetfile = $fs->get_file($context->id, 'theme_javis', 'preset', 0, '/', $filename))) {
        $scss .= $presetfile->get_content();
    } else {
        // Safety fallback - new installs etc.
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    }

    return $scss;
}

/**
 * Get SCSS to prepend: brand color, Javis brand variables and @font-face.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_javis_get_pre_scss($theme) {
    global $CFG;

    $scss = '';
    $configurable = [
        // Config key => [variableName, ...]. Prepended first, without !default, so it wins.
        'brandcolor' => ['primary'],
    ];

    foreach ($configurable as $configkey => $targets) {
        $value = isset($theme->settings->{$configkey}) ? $theme->settings->{$configkey} : null;
        if (empty($value)) {
            continue;
        }
        array_map(function($target) use (&$scss, $value) {
            $scss .= '$' . $target . ': ' . $value . ";\n";
        }, (array) $targets);
    }

    // Behat flag, mirroring Boost.
    if (defined('BEHAT_SITE_RUNNING')) {
        $scss .= "\$behatsite: true;\n";
    }

    // Javis brand variables (with !default) + @font-face declarations.
    $scss .= file_get_contents($CFG->dirroot . '/theme/javis/scss/pre.scss');

    // Admin raw pre-SCSS last.
    if (!empty($theme->settings->scsspre)) {
        $scss .= $theme->settings->scsspre;
    }

    return $scss;
}

/**
 * Inject additional SCSS after Bootstrap/Moodle (Javis identity layer).
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_javis_get_extra_scss($theme) {
    global $CFG;

    $content = '';

    // Optional background image (inherits Boost behaviour).
    $imageurl = $theme->setting_file_url('backgroundimage', 'backgroundimage');
    if (!empty($imageurl)) {
        $content .= '@media (min-width: 768px) { body {';
        $content .= "background-image: url('$imageurl'); background-size: cover;";
        $content .= '} }';
    }

    // Optional login background image.
    $loginbg = $theme->setting_file_url('loginbackgroundimage', 'loginbackgroundimage');
    if (!empty($loginbg)) {
        $content .= 'body.pagelayout-login #page {';
        $content .= "background-image: url('$loginbg'); background-size: cover;";
        $content .= '}';
    }

    // Javis custom CSS layer (rainbow, cards, navbar, footer, motion, dark fixes).
    $content .= file_get_contents($CFG->dirroot . '/theme/javis/scss/post.scss');

    // Admin raw post-SCSS last.
    if (!empty($theme->settings->scss)) {
        $content .= $theme->settings->scss;
    }

    return $content;
}

/**
 * Get precompiled CSS (delegates to the Boost baseline).
 *
 * @return string compiled css
 */
function theme_javis_get_precompiled_css() {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/boost/style/moodle.css');
}

/**
 * Serves files associated with the theme settings (logo, background images).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_javis_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM &&
            ($filearea === 'logo' || $filearea === 'backgroundimage' || $filearea === 'loginbackgroundimage')) {
        $theme = theme_config::load('javis');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    } else {
        send_file_not_found();
    }
}
