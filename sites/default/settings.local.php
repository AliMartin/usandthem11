<?php

$settings['update_free_access'] = FALSE;
$settings['file_private_path'] = DRUPAL_ROOT . '/private-files';
$settings['file_temp_path'] = DRUPAL_ROOT . '/tmp';
$settings['config_sync_directory'] = DRUPAL_ROOT . '/sync';
$settings['enable_html5_validation'] = FALSE;

$settings['trusted_host_patterns'] = [
  '^usandthem\.live$',
  '^.+\.usandthem\.live$',
  '^usandthem11\.ddev\.site$',
  '^.+\.usandthem11\.ddev\.site$',
];
