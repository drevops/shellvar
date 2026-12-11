<?php

declare(strict_types=1);

namespace DrevOps\Shellvar\Tests\Unit;

use DrevOps\Shellvar\Filter\AbstractFilter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use DrevOps\Shellvar\Config\Config;
use DrevOps\Shellvar\Filter\ExcludeLocalFilter;
use DrevOps\Shellvar\Filter\ExcludePrefixFilter;
use DrevOps\Shellvar\Variable\Variable;

/**
 * Class FilterUnitTest.
 *
 * Unit tests for the Filter class.
 */
#[CoversClass(ExcludePrefixFilter::class)]
#[CoversClass(AbstractFilter::class)]
#[CoversClass(ExcludeLocalFilter::class)]
class FilterUnitTest extends UnitTestBase {

  /**
   * Tests the ExcludePrefixFilter::filter() method.
   */
  #[DataProvider('dataProviderFilterExcludedPrefixedVars')]
  public function testFilterExcludedPrefixedVars(array $var_names, array $prefixes, array $expected): void {
    $vars = [];
    foreach ($var_names as $var_name) {
      $vars[] = new Variable($var_name);
    }

    $config = (new Config())->set('exclude-prefix', $prefixes);
    // @phpstan-ignore-next-line
    $filter = new ExcludePrefixFilter($config);
    $actual = $filter->filter($vars);

    $actual_names = [];
    foreach ($actual as $item) {
      // @phpstan-ignore-next-line
      $actual_names[] = $item->getName();
    }

    $this->assertEquals($expected, $actual_names);
  }

  /**
   * Data provider for testFilterExcludedPrefixedVars().
   */
  public static function dataProviderFilterExcludedPrefixedVars(): array {
    return [
      [[], [], []],
      [['VAR1'], [], ['VAR1']],
      [['VAR1'], ['RAND'], ['VAR1']],
      [['VAR1', 'VAR2'], ['RAND'], ['VAR1', 'VAR2']],
      [['VAR1', 'VAR2', 'VAR3_VAR31'], ['VAR3'], ['VAR1', 'VAR2']],
      [['VAR1', 'VAR2', 'VAR3_VAR31'], ['VAR3', 'RAND'], ['VAR1', 'VAR2']],
      [['VAR1', 'VAR2', 'VAR3_VAR31', 'VAR4_VAR41'], ['VAR3', 'VAR4', 'RAND'], ['VAR1', 'VAR2']],
      [['VAR1', 'VAR2', 'VAR31_VAR31', 'VAR4_VAR41'], ['VAR3_', 'VAR4', 'RAND'], ['VAR1', 'VAR2', 'VAR31_VAR31']],
    ];
  }

  /**
   * Tests the ExcludePrefixFilter::filter() method.
   */
  public function testFilterExcludedPrefixedVarsInvalid(): void {
    $vars = ['invalid1', new Variable('VAR1'), 'invalid2'];

    $filter = new ExcludePrefixFilter(new Config());
    $actual = $filter->filter($vars);

    $actual_names = [];
    foreach ($actual as $item) {
      // @phpstan-ignore-next-line
      $actual_names[] = $item->getName();
    }

    $this->assertEquals(['VAR1'], $actual_names);
  }

  /**
   * Tests the ExcludeLocalFilter::filter() method.
   */
  #[DataProvider('dataProviderFilterExcludedLocalVars')]
  public function testFilterExcludedLocalVars(array $var_names, ?bool $exclude_local, array $expected): void {
    $vars = [];
    foreach ($var_names as $var_name) {
      $vars[] = new Variable($var_name);
    }

    $config = new Config();
    if (!is_null($exclude_local)) {
      $config->set('exclude-local', $exclude_local);
    }

    $filter = new ExcludeLocalFilter($config);
    $actual = $filter->filter($vars);

    $actual_names = [];
    foreach ($actual as $item) {
      // @phpstan-ignore-next-line
      $actual_names[] = $item->getName();
    }

    $this->assertEquals($expected, $actual_names);
  }

  /**
   * Data provider for testFilterExcludedLocalVars().
   */
  public static function dataProviderFilterExcludedLocalVars(): array {
    return [
      [[], NULL, []],
      [[], TRUE, []],
      [['VAR1', 'var2', '_var3', 'Var4'], NULL, ['VAR1', 'var2', '_var3', 'Var4']],
      [['VAR1', 'var2', '_var3', 'Var4'], FALSE, ['VAR1', 'var2', '_var3', 'Var4']],
      [['VAR1', 'var2', '_var3', 'Var4'], TRUE, ['VAR1', 'Var4']],
      [['var1', '_var2'], TRUE, []],
    ];
  }

  /**
   * Tests that ExcludeLocalFilter::filter() drops non-variable entries.
   */
  #[DataProvider('dataProviderFilterExcludedLocalVarsInvalid')]
  public function testFilterExcludedLocalVarsInvalid(bool $exclude_local, array $expected): void {
    $vars = ['invalid1', new Variable('VAR1'), new Variable('var2'), 'invalid2'];

    $config = (new Config())->set('exclude-local', $exclude_local);
    // @phpstan-ignore-next-line
    $filter = new ExcludeLocalFilter($config);
    $actual = $filter->filter($vars);

    $actual_names = [];
    foreach ($actual as $item) {
      // @phpstan-ignore-next-line
      $actual_names[] = $item->getName();
    }

    $this->assertEquals($expected, $actual_names);
  }

  /**
   * Data provider for testFilterExcludedLocalVarsInvalid().
   */
  public static function dataProviderFilterExcludedLocalVarsInvalid(): array {
    return [
      [TRUE, ['VAR1']],
      [FALSE, ['VAR1', 'var2']],
    ];
  }

}
