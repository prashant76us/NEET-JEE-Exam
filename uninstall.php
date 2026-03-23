<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Drop tables
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}neetjee_questions");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}neetjee_tests");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}neetjee_results");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}neetjee_study_material");

// Delete options
$options = array(
    'neetjee_exam_type',
    'neetjee_questions_per_test',
    'neetjee_time_per_question',
    'neetjee_enable_analytics',
    'neetjee_enable_study_material'
);

foreach ($options as $option) {
    delete_option($option);
}

// Clear scheduled hooks
wp_clear_scheduled_hook('neetjee_daily_analytics');

// Remove any custom capabilities
$roles = array('administrator', 'editor', 'author', 'subscriber');
foreach ($roles as $role) {
    $role_obj = get_role($role);
    if ($role_obj) {
        $role_obj->remove_cap('take_neetjee_tests');
        $role_obj->remove_cap('manage_neetjee_questions');
    }
}