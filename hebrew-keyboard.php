<?php

/**
 * Plugin Name: Hebrew Virtual Keyboard
 * Description: Integrates a Hebrew virtual keyboard into Gravity Forms text fields, leveraging the Mottie Virtual Keyboard library to enhance user input experience.
 * Version: 1.0
 * Author: Mervan Agency
 * Author URI: mervanagency.io
 */

if (!defined('ABSPATH')) exit;

class Hebrew_Virtual_Keyboard_GF
{

    public function __construct()
    {
        // Enqueue assets on the front-end
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Initialize keyboard on Gravity Forms fields
        add_action('wp_footer', [$this, 'init_keyboard']);
    }

    public function enqueue_assets()
    {
        // jQuery 
        wp_enqueue_script('jquery');

        // Load Keyboard CSS & JS locally from plugin folder
        wp_enqueue_style('keyboard-css', plugin_dir_url(__FILE__) . 'assets/css/keyboard.css');

        // Main keyboard
        wp_enqueue_script('keyboard-js', plugin_dir_url(__FILE__) . 'assets/js/jquery.keyboard.js', ['jquery'], null, true);

        // Layouts
        wp_enqueue_script('keyboard-layouts-combined', plugin_dir_url(__FILE__) . 'assets/js/keyboard-layouts-combined.min.js', ['jquery', 'keyboard-js'], null, true);
        //wp_enqueue_script('keyboard-hebrew-layout', plugin_dir_url(__FILE__) . 'assets/js/layouts.hebrew.js', ['jquery', 'keyboard-js'], null, true);

        // Language
        wp_enqueue_script('keyboard-hebrew-lang', plugin_dir_url(__FILE__) . 'assets/js/he.min.js', ['jquery', 'keyboard-js'], null, true);

        // Caret
        wp_enqueue_script('keyboard-hebrew-caret', plugin_dir_url(__FILE__) . 'assets/js/jquery.keyboard.extension-caret.min.js', ['jquery', 'keyboard-js'], null, true);

        // Extension all
        wp_enqueue_script('keyboard-hebrew-caret', plugin_dir_url(__FILE__) . 'assets/js/jquery.keyboard.extension-all.min.js', ['jquery', 'keyboard-js'], null, true);
    }


    public function init_keyboard()
    {
?>
        <script>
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
                            "inputmode": "none",
                        }).css({
                            "direction": "rtl",
                            "text-align": "right",
                            "cursor": "text"
                            // "unicode-bidi": "bidi-override"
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
        </script>
<?php
    }
}

// Initialize plugin
new Hebrew_Virtual_Keyboard_GF();
