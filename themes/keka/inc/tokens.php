<?php
/**
 * The design's values for PHP: the colours of the letters, the screens in "sizes" and in preloads.
 * Made from src/design/tokens.json by "npm run build". Change it there.
 *
 * @package KEKA
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const KEKA_COLOURS = array(
	'paper'       => '#ffffff',
	'ink'         => '#111111',
	'soft'        => '#3d3d3d',
	'grey'        => '#6f6f6f',
	'faint'       => '#d2d2d2',
	'rule'        => '#e6e6e6',
	'wash'        => '#f3f3f2',
	'alert'       => '#b3261e',
	'night'       => '#0d0d0d',
	'night-rule'  => '#262626',
	'night-line'  => '#222222',
	'night-faint' => '#5a5a5a',
	'night-grey'  => '#9a9a9a',
	'night-soft'  => '#bdbdbd',
	'night-alert' => '#ff9d94',
	'light'       => '#ffffff',
	'film'        => '#0b0b0b',
	'swatch'      => '#ccc',
);

const KEKA_SCREENS = array(
	'upright'     => '(max-aspect-ratio: 20/21)',
	'lying'       => '(min-aspect-ratio: 20/21)',
	'below-slim'  => '(max-width: 599px)',
	'from-slim'   => '(min-width: 600px)',
	'below-phone' => '(max-width: 699px)',
	'from-phone'  => '(min-width: 700px)',
	'below-pair'  => '(max-width: 759px)',
	'from-pair'   => '(min-width: 760px)',
	'below-stage' => '(max-width: 819px)',
	'from-stage'  => '(min-width: 820px)',
	'below-desk'  => '(max-width: 899px)',
	'from-desk'   => '(min-width: 900px)',
	'below-piece' => '(max-width: 959px)',
	'from-piece'  => '(min-width: 960px)',
	'below-wide'  => '(max-width: 999px)',
	'from-wide'   => '(min-width: 1000px)',
);
