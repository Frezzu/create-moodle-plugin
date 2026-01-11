#!/usr/bin/env php
<?php

/**
 * Post-create-project initialization script.
 * Parses folder name and replaces placeholders.
 */

declare(strict_types=1);

// Colors for terminal output
const COLOR_GREEN = "\033[0;32m";
const COLOR_YELLOW = "\033[1;33m";
const COLOR_RED = "\033[0;31m";
const COLOR_BLUE = "\033[0;34m";
const COLOR_RESET = "\033[0m";

function log_info(string $message): void {
    echo COLOR_BLUE . "ℹ️  " . $message . COLOR_RESET . PHP_EOL;
}

function log_success(string $message): void {
    echo COLOR_GREEN . "✅ " . $message . COLOR_RESET . PHP_EOL;
}

function log_warning(string $message): void {
    echo COLOR_YELLOW . "⚠️  " . $message . COLOR_RESET . PHP_EOL;
}

function log_error(string $message): void {
    echo COLOR_RED . "❌ " . $message . COLOR_RESET . PHP_EOL;
}

function parse_folder_name(string $folder_name): array {
    // Remove optional "moodle-" prefix
    $name = preg_replace('/^moodle-/', '', $folder_name);
    
    // Split by underscore to get type and plugin name
    $parts = explode('_', $name, 2);
    
    if (count($parts) !== 2) {
        log_error("Invalid folder name format. Expected: [moodle-]<type>_<name>");
        log_info("Examples: moodle-local_my_plugin, mod_quiz_extra, block_dashboard");
        exit(1);
    }
    
    [$type, $plugin_name] = $parts;
    
    // Validate plugin type
    $valid_types = ['local', 'mod', 'block', 'theme', 'tool', 'report', 'auth', 'enrol', 'format', 'filter'];
    if (!in_array($type, $valid_types, true)) {
        log_warning("Plugin type '$type' is not in common types list.");
        log_info("Common types: " . implode(', ', $valid_types));
        echo "Continue anyway? [y/N]: ";
        $response = trim(fgets(STDIN));
        if (strtolower($response) !== 'y') {
            exit(1);
        }
    }
    
    $frankenstyle = $type . '_' . $plugin_name;
    $plugin_path = $type . '/' . $plugin_name;
    
    return [
        'type' => $type,
        'name' => $plugin_name,
        'frankenstyle' => $frankenstyle,
        'path' => $plugin_path,
    ];
}

function replace_in_file(string $file_path, array $replacements): void {
    $content = file_get_contents($file_path);
    $content = str_replace(array_keys($replacements), array_values($replacements), $content);
    file_put_contents($file_path, $content);
}

function replace_placeholders(string $base_dir, array $plugin_info): void {
    $replacements = [
        '__PLUGIN_TYPE__' => $plugin_info['type'],
        '__PLUGIN_NAME__' => $plugin_info['name'],
        '__PLUGIN_FRANKENSTYLE__' => $plugin_info['frankenstyle'],
        '__PLUGIN_PATH__' => $plugin_info['path'],
    ];
    
    // Files to process
    $files_to_process = [
        'composer.json',
        'version.php',
        'lang/en/__PLUGIN_FRANKENSTYLE__.php',
    ];
    
    foreach ($files_to_process as $file) {
        $file_path = $base_dir . '/' . $file;
        if (file_exists($file_path)) {
            replace_in_file($file_path, $replacements);
            log_success("Updated: $file");
        }
    }
    
    // Rename language file
    $old_lang_file = $base_dir . '/lang/en/__PLUGIN_FRANKENSTYLE__.php';
    $new_lang_file = $base_dir . '/lang/en/' . $plugin_info['frankenstyle'] . '.php';
    if (file_exists($old_lang_file)) {
        rename($old_lang_file, $new_lang_file);
        log_success("Renamed language file to: " . $plugin_info['frankenstyle'] . '.php');
    }
}

function cleanup(string $base_dir): void {
    // Remove init script
    $init_script = $base_dir . '/bin/init.php';
    if (file_exists($init_script)) {
        unlink($init_script);
        log_success("Removed init script");
    }
}

// Main execution
log_info("Initializing Moodle plugin...");

$base_dir = getcwd();
$folder_name = basename($base_dir);

log_info("Folder name: $folder_name");

$plugin_info = parse_folder_name($folder_name);

echo PHP_EOL;
log_info("Detected configuration:");
echo "  Type:         " . $plugin_info['type'] . PHP_EOL;
echo "  Name:         " . $plugin_info['name'] . PHP_EOL;
echo "  Frankenstyle: " . $plugin_info['frankenstyle'] . PHP_EOL;
echo "  Path:         " . $plugin_info['path'] . PHP_EOL;
echo PHP_EOL;

echo "Proceed with initialization? [Y/n]: ";
$response = trim(fgets(STDIN));
if (strtolower($response) === 'n') {
    log_warning("Initialization cancelled");
    exit(0);
}

log_info("Replacing placeholders...");
replace_placeholders($base_dir, $plugin_info);

log_info("Cleaning up...");
cleanup($base_dir);

echo PHP_EOL;
log_success("Plugin initialized successfully!");
echo PHP_EOL;
log_info("Next steps:");
echo "  1. Run 'composer install' to install dependencies" . PHP_EOL;
echo "  2. Run 'composer setup' to configure moodle-docker" . PHP_EOL;
echo "  3. Run 'composer compose-up' to start containers" . PHP_EOL;
echo "  4. Run 'composer db-init' to initialize database" . PHP_EOL;
echo PHP_EOL;
