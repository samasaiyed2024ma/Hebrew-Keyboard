<?php

/**
 * Plugin Name: Hebrew Virtual Keyboard
 * Description: Integrates a Hebrew virtual keyboard into Gravity Forms text fields, leveraging the Mottie Virtual Keyboard library to enhance user input experience.
 * Version: 1.1.0
 * Author: Mervan Agency
 * Author URI: https://mervanagency.io
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) exit;

class Hebrew_Virtual_Keyboard_GF
{
    const FIELD_CLASS = 'hebrew-keyboard';

    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_on_singular'], 20);
        add_action('gform_enqueue_scripts', [$this, 'maybe_enqueue_from_gf'], 10, 2);
    }

    public function register_assets()
    {
        if (is_admin()) {
            return;
        }

        $base = plugin_dir_url(__FILE__) . 'assets/';

        $ver = '1.0';

        wp_register_style('keyboard-css', $base . 'css/keyboard.css', [], $ver);

        wp_register_script('keyboard-js', $base . 'js/jquery.keyboard.js', ['jquery'], $ver, true);
        wp_register_script('keyboard-layouts-combined', $base . 'js/keyboard-layouts-combined.min.js', ['jquery', 'keyboard-js'], $ver, true);
        wp_register_script('keyboard-hebrew-lang', $base . 'js/he.min.js', ['jquery', 'keyboard-js'], $ver, true);
        wp_register_script('keyboard-hebrew-caret', $base . 'js/jquery.keyboard.extension-caret.min.js', ['jquery', 'keyboard-js'], $ver, true);
        wp_register_script('keyboard-extension-all', $base . 'js/jquery.keyboard.extension-all.min.js', ['jquery', 'keyboard-js'], $ver, true);

        $inline_js = $this->get_init_script();
        wp_add_inline_script('keyboard-extension-all', $inline_js, 'after');
    }

    public function maybe_enqueue_on_singular()
    {
        if (!is_singular()) {
            return;
        }

        $post = get_post();
        if (!$post || empty($post->post_content)) {
            return;
        }

        $has_shortcode = has_shortcode($post->post_content, 'gravityform');
        $has_block     = function_exists('has_block') && has_block('gravityforms/form', $post);

        if (!$has_shortcode && !$has_block) {
            return;
        }

        if (class_exists('GFAPI') && preg_match_all('/\[gravityform\b[^\]]*\bid=["\']?(\d+)/i', $post->post_content, $matches)) {
            foreach ($matches[1] as $form_id) {
                $form = GFAPI::get_form((int) $form_id);
                if (is_array($form) && $this->form_has_target_class($form)) {
                    $this->enqueue_keyboard_assets();
                    return;
                }
            }
            return;
        }

        // Fallback if block/shortcode ID cannot be parsed with GFAPI.
        $this->enqueue_keyboard_assets();
    }

    public function maybe_enqueue_from_gf($form, $is_ajax)
    {
        if (is_array($form) && $this->form_has_target_class($form)) {
            $this->enqueue_keyboard_assets();
        }
    }

    private function form_has_target_class(array $form)
    {
        if (empty($form['fields']) || !is_array($form['fields'])) {
            return false;
        }

        $pattern = '/\b' . preg_quote(self::FIELD_CLASS, '/') . '\b/';

        foreach ($form['fields'] as $field) {
            $css_class = isset($field->cssClass) ? (string) $field->cssClass : '';
            if ($css_class !== '' && preg_match($pattern, $css_class)) {
                return true;
            }
        }

        return false;
    }

    private function enqueue_keyboard_assets()
    {
        wp_enqueue_style('keyboard-css');
        wp_enqueue_script('keyboard-js');
        wp_enqueue_script('keyboard-layouts-combined');
        wp_enqueue_script('keyboard-hebrew-lang');
        wp_enqueue_script('keyboard-hebrew-caret');
        wp_enqueue_script('keyboard-extension-all');
    }

    private function get_init_script()
    {
        return <<<'JS'
jQuery(document).ready(function($) {

    // Move caret to end without flicker
    function moveCaretToEnd(el) {
        if (!el) return;

        try {
            var len = el.value.length;

            // Use requestAnimationFrame to run after plugin redraw
            requestAnimationFrame(function() {
                if (typeof el.setSelectionRange === 'function') {
                    el.setSelectionRange(len, len); // collapse caret
                } else if (typeof el.selectionStart === 'number') {
                    el.selectionStart = el.selectionEnd = len;
                } else if (el.createTextRange) {
                    var range = el.createTextRange();
                    range.collapse(false);
                    range.select();
                }
            });
        } catch (err) {}
    }

    // Backspace key functionality
    $(document).on('focus', '.hebrew-keyboard input[type="text"], .hebrew-keyboard textarea', function() {
        var kb = $(this).getkeyboard();
        if (kb && kb.$keyboard) {
            var $field = $(this); // the input
            var $kb = $(kb.$keyboard); // the keyboard

            // Unbind old, then bind new
            $kb.off('click.backspace touchstart.backspace', '.ui-keyboard-bksp');
            $kb.on('click.backspace touchstart.backspace', '.ui-keyboard-bksp', function(e) {
                e.preventDefault(); // stop plugin’s default behavior

                var val = $field.val();
                
                // Remove last character only
                if (val.length > 0) {
                    $field.val(val.substring(0, val.length - 1));
                }

                moveCaretToEnd($field[0]);

                if (document.activeElement !== $field[0]) {
                    $field.focus();
                }
            });

            // Keep caret at end after any key
            $kb.off('click.hebrew-keys touchstart.hebrew-keys').on('click.hebrew-keys touchstart.hebrew-keys', '.ui-keyboard-button', function() {
                requestAnimationFrame(function() {
                    moveCaretToEnd($field[0]);
                    if (document.activeElement !== $field[0]) {
                        $field.focus();
                    }
                });
            });
        }
    });

    function attachHebrewKeyboard(context) {
        $(context).find('.hebrew-keyboard input[type="text"], .hebrew-keyboard textarea').each(function() {
            var $field = $(this);

            if ($field.data('keyboard')) return;

            // Disable native keyboard and Force RTL at browser level
            $field.attr({
                "dir": "rtl",
                "inputmode": "none"
            }).css({
                "direction": "rtl",
                "text-align": "right",
                "cursor": "text"
            });

            moveCaretToEnd(this);

            $field.keyboard({
                layout: 'hebrew-qwerty',
                language: 'he',
                rtl: true,
                autoAccept: true,
                usePreview: false,
                caretToEnd: true,
                beforeInsert: function(e, keyboard, el, textToAdd) {
                    // Ignore special keys
                    if (!textToAdd || textToAdd.match(/^{.*}$/)) {
                        return false;
                    }

                    // Ignore bksp key
                    if (textToAdd === "\b") {
                        return false;
                    }

                    // Append character at end
                    el.value += textToAdd;
                    moveCaretToEnd(el);
                    return false;
                }
            });

            // Always ensure caret is at end on focus/input
            $field.on('focus input', function() {
                moveCaretToEnd(this);
            });
        });
    }

    attachHebrewKeyboard(document);

    // Re-initialize after Gravity Forms AJAX render
    $(document).on('gform_post_render', function(event, formId) {
        attachHebrewKeyboard('#gform_' + formId);
    });
});
JS;
    }
}

// Initialize plugin
new Hebrew_Virtual_Keyboard_GF();
