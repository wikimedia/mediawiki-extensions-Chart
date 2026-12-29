<?php
namespace MediaWiki\Extension\Chart;

use MediaWiki\Api\ApiBase;
use MediaWiki\Api\ApiMain;
use MediaWiki\Extension\JsonConfig\GlobalJsonLinks;
use Wikimedia\ObjectCache\WANObjectCache;
use Wikimedia\ParamValidator\ParamValidator;

/**
 * Get some useful statistics of Chart usage
 */
class ApiChartInfo extends ApiBase {

	public function __construct(
		ApiMain $main,
		string $action,
		private readonly WANObjectCache $cache,
		private readonly GlobalJsonLinks $globalJsonLinks,
	) {
		parent::__construct( $main, $action );
	}

	public function execute() {
		$params = $this->extractRequestParams();
		$global = $params['global'];
		$data = [
			'pagesWithCharts' => $this->pagesWithCharts( $global ),
			'global' => $global,
		];
		$this->getResult()->addValue( null, $this->getModuleName(), $data );
	}

	/** @inheritDoc */
	public function getAllowedParams() {
		return [
			'global' => [
				ParamValidator::PARAM_TYPE => 'boolean',
				ParamValidator::PARAM_DEFAULT => false,
			],
		];
	}

	/** @inheritDoc */
	protected function getExamplesMessages() {
		return [
			'action=chartinfo&formatversion=2&format=jsonfm'
				=> 'apihelp-chartinfo-example-1',
			'action=chartinfo&global=0&formatversion=2&format=jsonfm'
				=> 'apihelp-chartinfo-example-2',
		];
	}

	/** @inheritDoc */
	public function isInternal() {
		return true;
	}

	private function pagesWithCharts( bool $global ): int {
		$callback = function () use ( $global ) {
			return $this->globalJsonLinks
				->countLinksMatchingSuffix( '.chart', $global );
		};

		$builder = $this->cache->buildGetWithSetCallback()
			->keepForAnHour()
			->callback( $callback );
		if ( $global ) {
			$builder->globalKey( 'chartinfo', 'global' );
		} else {
			$builder->key( 'chartinfo', 'local' );
		}
		return $builder->fetch();
	}
}
