<?php
// Read-only checks: display overrides are in memory and never saved.
$view=\Drupal\views\Views::getView('shows');
$view->setDisplay('block_1');
$view->execute();
$dates=array_map(fn($row)=>$row->_entity->get('field_show_date')->value,$view->result);
if (count($dates)!==5) { throw new RuntimeException('Upcoming results incorrect.'); }
foreach ($dates as $date) { if ($date<date('Y-m-d')) { throw new RuntimeException('Past date in upcoming results.'); } }
$view=\Drupal\views\Views::getView('shows'); $view->setDisplay('page_1');
$filters=$view->display_handler->getOption('filters');
$filters['nid']=['id'=>'nid','table'=>'node_field_data','field'=>'nid','plugin_id'=>'numeric','operator'=>'=','value'=>['value'=>-1]];
$view->display_handler->setOption('filters',$filters);
$render=$view->render(); $html=(string)\Drupal::service('renderer')->renderRoot($render);
if (!str_contains($html,'facebook.com/usandthem.live') || !str_contains($html,'there aren’t any shows')) { throw new RuntimeException('Empty state missing.'); }
echo "Upcoming dates and empty state passed.\n";
