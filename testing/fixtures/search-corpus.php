<?php
/**
 * Synthetic documents and human-authored relevance judgments shared by benchmarks and unit tests.
 */

const RELEVANSSI_TEST_CORPUS_VERSION = 1;

/**
 * Builds the same document stream at every size, with fixed judged documents at the start.
 */
function relevanssi_test_corpus_documents( int $size ): Generator {
	$anchors = array(
		array( 'water-filter-manual', 'Water filter maintenance manual', 'A water filter needs cleaning after each expedition. This water filter guide explains flushing, cartridge care, and flow testing.' ),
		array( 'filter-cartridge-guide', 'Replacing a cartridge', 'Use this water filter cartridge guide to restore flow after a long trip.' ),
		array( 'trail-camera-manual', 'Trail camera setup manual', 'Position the trail camera at a clear crossing. Pair the trail camera sensor and test a recording before leaving.' ),
		array( 'camera-battery-guide', 'Choosing batteries for a camera', 'Choose cold-weather batteries when a trail camera will be left outside.' ),
		array( 'winter-shelter-manual', 'Winter shelter construction manual', 'Build a winter shelter before nightfall. A winter shelter needs ventilation, insulation, and a clear exit.' ),
		array( 'shelter-checklist', 'Cold-weather packing checklist', 'Pack spare cord and a shovel before leaving for a winter shelter.' ),
		array( 'solar-charger-manual', 'Solar charger setup manual', 'Angle the solar charger toward the sun. Test the solar charger output and check the cable before an expedition.' ),
		array( 'charger-cable-guide', 'Replacing a charging cable', 'Match the cable to the port on the solar charger before trying to charge a battery.' ),
	);

	foreach ( array_slice( $anchors, 0, $size ) as list( $slug, $title, $content ) ) {
		yield array( 'slug' => $slug, 'title' => $title, 'content' => $content );
	}

	$topics = array(
		array( 'Field notes', 'water filter, cleaning, and temperature' ),
		array( 'Equipment log', 'trail camera alignment and mounting' ),
		array( 'Cold weather briefing', 'winter expedition shelter construction' ),
		array( 'Repair report', 'solar charger, battery storage, and shade' ),
		array( 'Route notes', 'river crossings, map scale, and camp access' ),
		array( 'Kitchen checklist', 'stove fuel, utensils, and storage' ),
		array( 'Gear review', 'seam repair, rope handling, and insulation' ),
		array( 'Trail maintenance', 'drainage, gravel, erosion, and signposts' ),
	);
	$locations = array( 'alpine valley', 'coastal ridge', 'pine forest', 'open moor', 'river delta', 'rocky plateau', 'cedar grove' );
	$activities = array( 'Inspect the equipment after travel.', 'Record the changes in a shared notebook.', 'Compare the field notes with earlier observations.' );

	for ( $index = count( $anchors ); $index < $size; ++$index ) {
		list( $title, $topic ) = $topics[ $index % count( $topics ) ];
		$location = $locations[ intdiv( $index, count( $topics ) ) % count( $locations ) ];
		$activity = $activities[ intdiv( $index, count( $locations ) * count( $topics ) ) % count( $activities ) ];
		yield array(
			'slug'    => "field-record-$index",
			'title'   => "$title from the $location",
			'content' => "Record $index discusses $topic in the $location. $activity",
		);
	}
}

function relevanssi_test_corpus_queries(): array {
	return array(
		array( 'search' => 'water filter', 'judgments' => array( 'water-filter-manual' => 3, 'filter-cartridge-guide' => 1 ) ),
		array( 'search' => 'trail camera', 'judgments' => array( 'trail-camera-manual' => 3, 'camera-battery-guide' => 1 ) ),
		array( 'search' => '"winter shelter"', 'judgments' => array( 'winter-shelter-manual' => 3, 'shelter-checklist' => 1 ) ),
		array( 'search' => 'solar charger', 'judgments' => array( 'solar-charger-manual' => 3, 'charger-cable-guide' => 1 ) ),
		array( 'search' => 'unlistedfictitiousdevice', 'judgments' => array() ),
	);
}

/**
 * Scores the first relevant result and discounts low-ranked results at depth 10.
 *
 * @param string[]         $slugs     Ordered results.
 * @param array<string,int> $judgments Relevance grades keyed by document slug.
 * @return array{reciprocal_rank:float,ndcg_at_10:float}
 */
function relevanssi_test_corpus_relevance( array $slugs, array $judgments ): array {
	$grades = array_map(
		function ( $slug ) use ( $judgments ) {
			return $judgments[ $slug ] ?? 0;
		},
		array_slice( $slugs, 0, 10 )
	);
	$first_relevant = 0.0;
	foreach ( $grades as $offset => $grade ) {
		if ( $grade > 0 ) {
			$first_relevant = 1.0 / ( $offset + 1 );
			break;
		}
	}

	rsort( $judgments, SORT_NUMERIC );
	$ideal = relevanssi_test_corpus_discounted_gain( array_slice( $judgments, 0, 10 ) );
	return array(
		'reciprocal_rank' => $first_relevant,
		'ndcg_at_10'      => $ideal > 0 ? relevanssi_test_corpus_discounted_gain( $grades ) / $ideal : 0.0,
	);
}

function relevanssi_test_corpus_discounted_gain( array $grades ): float {
	$gain = 0.0;
	foreach ( $grades as $offset => $grade ) {
		$gain += ( 2 ** $grade - 1 ) / log( $offset + 2, 2 );
	}
	return $gain;
}
