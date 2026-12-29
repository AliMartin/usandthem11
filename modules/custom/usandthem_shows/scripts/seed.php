<?php
/**
 * Create ten clearly marked test shows. Run with drush php:script.
 * Re-running skips existing fixtures. Delete these before publishing real dates.
 */
use Drupal\node\Entity\Node;
$venues = [
 ['Olympia (test)', 'Paris', 'France'],
 ['O2 Academy (test)', 'Bristol', 'United Kingdom'],
 ['Paradiso (test)', 'Amsterdam', 'Netherlands'],
 ['Columbia Theater (test)', 'Berlin', 'Germany'],
 ['Olympia (test)', 'Paris', 'France'],
 ['Sala Apolo (test)', 'Barcelona', 'Spain'],
 ['Vicar Street (test)', 'Dublin', 'Ireland'],
 ['Alcatraz (test)', 'Milan', 'Italy'],
 ['Vega (test)', 'Copenhagen', 'Denmark'],
 ['AB (test)', 'Brussels', 'Belgium'],
];
foreach ($venues as $i => [$venue, $city, $country]) {
 $title = 'TEST SHOW ' . ($i + 1) . ': ' . $venue . ', ' . $city;
 if (\Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type','show')->condition('title',$title)->count()->execute()) { continue; }
 $date = (new DateTimeImmutable('today'))->modify('+' . (7 + $i * 14) . ' days')->format('Y-m-d');
 Node::create(['type'=>'show','title'=>$title,'status'=>1,'uid'=>1,'promote'=>0,'field_show_date'=>$date,'field_show_country'=>$country,'field_show_venue'=>$venue,'field_show_city'=>$city,'field_show_tickets'=>['uri'=>'https://example.com/tickets/test-show-'.($i+1)],'path'=>['pathauto'=>1]])->save();
}
