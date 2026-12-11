<?php

declare(strict_types=1);

namespace DrevOps\Shellvar\Filter;

use DrevOps\Shellvar\AbstractManager;
use DrevOps\Shellvar\Variable\Variable;

/**
 * Class FilterManager.
 *
 * Manage filters and apply filtering.
 */
class FilterManager extends AbstractManager {

  /**
   * Filters variables.
   *
   * Filters are created on each call, so they process the configuration as it
   * is at the time of filtering.
   *
   * @param \DrevOps\Shellvar\Variable\Variable[] $variables
   *   Variables list.
   *
   * @return \DrevOps\Shellvar\Variable\Variable[]
   *   Filter variables using discovered filters.
   */
  public function filter(array $variables): array {
    /** @var \DrevOps\Shellvar\Filter\FilterInterface[] $filters */
    $filters = $this->factory->createAll($this->config);

    usort($filters, static fn(FilterInterface $a, FilterInterface $b): int => $b::getPriority() <=> $a::getPriority());

    foreach ($filters as $filter) {
      $variables = $filter->filter($variables);
    }

    return array_filter($variables, static fn(mixed $variable): bool => $variable instanceof Variable);
  }

  /**
   * {@inheritdoc}
   */
  protected static function getDiscoveryDirectory(): string {
    return __DIR__ . '/../Filter';
  }

}
